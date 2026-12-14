<?php

namespace App\Services\Storage;

use App\Models\StorageConnection;
use App\Models\User;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

final class StorageConnectionService
{
    /**
     * Builds a filesystem for the selected local or S3 connection using its current credentials.
     */
    public function disk(StorageConnection $connection): FilesystemAdapter
    {
        if ($connection->provider === 'local') {
            return Storage::disk('local');
        }

        return Storage::build([
            'driver' => 's3', 'bucket' => $connection->bucket, 'region' => $connection->region,
            'root' => $connection->prefix, 'visibility' => 'private', 'stream_reads' => true, 'throw' => true,
            'http' => ['connect_timeout' => 5, 'timeout' => 90],
        ] + ($connection->credentials ?? []));
    }

    /**
     * Registers or updates a storage connection with the validated destination and authentication settings.
     */
    public function save(array $data, User $actor): StorageConnection
    {
        return DB::transaction(function () use ($data, $actor) {
            $prefix = trim($data['prefix'] ?? '', '/');
            DB::selectOne('SELECT pg_advisory_xact_lock(hashtextextended(?, 0))', ['hrms.storage.bucket.'.$data['bucket']]);
            $existing = StorageConnection::where('provider', 's3')->where('bucket', $data['bucket'])->pluck('prefix');
            if ($existing->contains(fn (string $other) => $other === '' || $prefix === '' || $other === $prefix
                || str_starts_with($prefix, $other.'/') || str_starts_with($other, $prefix.'/'))) {
                throw ValidationException::withMessages(['prefix' => 'Use a storage prefix that does not overlap an existing connection.']);
            }
            $connection = StorageConnection::create([
                'provider' => 's3', 'name' => $data['name'], 'bucket' => $data['bucket'], 'region' => $data['region'],
                'prefix' => $prefix, 'credentials' => $this->credentials($data),
            ]);
            activity('storage')->performedOn($connection)->causedBy($actor)->event('configured')->log('Storage connection configured');

            return $connection;
        });
    }

    /**
     * Replaces credentials for the S3 connection while retaining its bucket and prefix.
     */
    public function rotate(StorageConnection $connection, array $data, User $actor): StorageConnection
    {
        abort_unless($connection->provider === 's3', 422, 'Credentials are only used by S3 connections.');

        return DB::transaction(function () use ($connection, $data, $actor) {
            $connection = StorageConnection::query()->lockForUpdate()->findOrFail($connection->id);
            $connection->forceFill([
                'credentials' => $this->credentials($data), 'tested_at' => null, 'test_passed' => null,
            ])->save();
            activity('storage')->performedOn($connection)->causedBy($actor)->event('credentials_rotated')->log('Storage connection credentials updated');

            return $connection;
        });
    }

    /**
     * Builds the encrypted credential fields from access keys or the SDK's configured identity.
     */
    private function credentials(array $data): ?array
    {
        return $data['authentication'] === 'access_key' ? [
            'key' => $data['access_key'], 'secret' => $data['secret_key'],
        ] + (isset($data['session_token']) ? ['token' => $data['session_token']] : []) : null;
    }

    /**
     * Probes read, write, list, and delete permissions with an isolated temporary object.
     */
    public function test(StorageConnection $connection): bool
    {
        $path = '.hrms-connection-tests/'.Str::uuid().'/probe';
        $disk = null;
        $passed = false;
        $created = false;
        try {
            $disk = $this->disk($connection);
            $this->write($connection, $disk, $path, 'hrms storage connection probe');
            $created = true;
            $passed = $disk->get($path) === 'hrms storage connection probe'
                && in_array($path, $disk->files(dirname($path)), true);
        } catch (Throwable $error) {
            logger()->warning('Storage connection test failed.', ['connection' => $connection->uuid, 'error_type' => $error::class]);
        } finally {
            if ($created) {
                try {
                    $passed = $disk->delete($path) && ! $disk->exists($path) && $passed;
                } catch (Throwable) {
                    $passed = false;
                }
            }
            $connection->forceFill(['test_passed' => $passed, 'tested_at' => now()])->save();
        }

        return $passed;
    }

    /**
     * Streams a file to the target disk and blocks overwriting an existing S3 object.
     */
    public function write(StorageConnection $connection, FilesystemAdapter $disk, string $path, mixed $contents): void
    {
        if ($disk instanceof AwsS3V3Adapter) {
            $disk->getClient()->putObject([
                'Bucket' => $connection->bucket,
                'Key' => ltrim($connection->prefix.'/'.$path, '/'),
                'Body' => $contents,
                'IfNoneMatch' => '*',
                'ServerSideEncryption' => 'AES256',
            ]);

            return;
        }

        if ($disk->exists($path) || ! $disk->put($path, $contents)) {
            throw new RuntimeException('Could not create the managed file.');
        }
    }
}
