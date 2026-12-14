<?php

namespace App\Services\Storage;

use App\Models\ManagedFile;
use App\Models\StorageConnection;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class ManagedFileService
{
    public function __construct(private readonly StorageConnectionService $connections) {}

    /**
     * Coordinates ordinary uploads and deletes with storage migration's exclusive lock at cutover.
     */
    public function lockWrites(bool $exclusive = false): void
    {
        DB::selectOne($exclusive
            ? 'SELECT pg_advisory_xact_lock(hashtextextended(?, 0))'
            : 'SELECT pg_advisory_xact_lock_shared(hashtextextended(?, 0))', ['hrms.storage.writes']);
    }

    /**
     * Writes a private file to the active storage connection and registers its checksum and metadata.
     */
    public function upload(UploadedFile $upload, string $directory, ?int $actor = null): ManagedFile
    {
        $directory = $this->assertPath($directory);
        $uuid = (string) Str::uuid();
        $extension = strtolower((string) $upload->guessExtension());
        $path = $directory.'/'.$uuid.'.'.(preg_match('/^[a-z0-9]{1,12}$/D', $extension) ? $extension : 'bin');
        $source = $upload->getRealPath();
        $sha256 = hash_file('sha256', $source);
        $size = $upload->getSize();
        if ($sha256 === false || $size === false || $size < 1) {
            throw new RuntimeException('The uploaded file could not be read.');
        }
        $record = null;
        try {
            return DB::transaction(function () use ($upload, $uuid, $source, $path, $actor, $sha256, $size, &$record) {
                $this->lockWrites();
                $connection = StorageConnection::where('active', true)->firstOrFail();
                $disk = $this->connections->disk($connection);
                $stream = fopen($source, 'rb');
                if ($stream === false) {
                    throw new RuntimeException('The uploaded stream could not be opened.');
                }
                try {
                    $this->connections->write($connection, $disk, $path, $stream);
                } finally {
                    fclose($stream);
                }
                $record = new ManagedFile([
                    'storage_connection_id' => $connection->id, 'path' => $path,
                    'original_filename' => $this->filename($upload->getClientOriginalName()),
                    'mime_type' => $upload->getMimeType() ?? 'application/octet-stream',
                    'size_bytes' => $size, 'sha256' => $sha256, 'uploaded_by' => $actor,
                ]);
                $record->uuid = $uuid;
                $record->setRelation('connectionRecord', $connection);
                $record->save();

                return $record;
            });
        } catch (Throwable $error) {
            if ($record !== null) {
                $this->discard($record);
            }
            throw $error;
        }
    }

    /**
     * Registers a legacy local file with managed storage while keeping its existing path.
     */
    public function importLocal(string $path, string $name, string $mime, ?int $actor = null): ManagedFile
    {
        $path = $this->assertPath($path);

        return DB::transaction(function () use ($path, $name, $mime, $actor) {
            $this->lockWrites();
            $file = ManagedFile::where('path', $path)->lockForUpdate()->first();
            if ($file !== null && $file->availability !== 'missing') {
                return $file;
            }
            $connection = StorageConnection::where('provider', 'local')->firstOrFail();
            $disk = $this->connections->disk($connection);
            $exists = $disk->exists($path);
            $sha256 = $exists ? $this->checksum($disk, $path) : null;
            $file ??= new ManagedFile;
            $file->fill([
                'path' => $path, 'storage_connection_id' => $connection->id, 'original_filename' => $this->filename($name),
                'mime_type' => $exists && $mime === 'application/octet-stream' ? ($disk->mimeType($path) ?: $mime) : $mime,
                'size_bytes' => $exists ? $disk->size($path) : 0,
                'sha256' => $sha256, 'availability' => $exists ? 'available' : 'missing',
                'uploaded_by' => $actor,
            ])->save();

            return $file;
        });
    }

    /**
     * Selects the filesystem assigned to the individual managed file.
     */
    public function disk(ManagedFile $file): FilesystemAdapter
    {
        return $this->connections->disk($file->connectionRecord);
    }

    /**
     * Streams the file from its recorded storage connection using the original download name.
     */
    public function download(ManagedFile $file, ?string $name = null): StreamedResponse
    {
        $path = $this->assertPath($file->path);
        $disk = $this->disk($file);
        abort_unless($file->availability === 'available' && $disk->exists($path), 404);

        return $disk->download($path, $name === null ? $file->original_filename : $this->filename($name), [
            'Content-Type' => $file->mime_type, 'X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * Computes SHA-256 by streaming a file so verification works without loading the object into memory.
     */
    public function checksum(FilesystemAdapter $disk, string $path): string
    {
        $stream = $disk->readStream($this->assertPath($path));
        if (! is_resource($stream)) {
            throw new RuntimeException('The stored file could not be read.');
        }
        try {
            $hash = hash_init('sha256');
            if (hash_update_stream($hash, $stream) === false) {
                throw new RuntimeException('The stored file could not be hashed.');
            }

            return hash_final($hash);
        } finally {
            fclose($stream);
        }
    }

    /**
     * Cleans up the stored object after a failed upload or a workflow rollback.
     */
    public function discard(ManagedFile $file): void
    {
        try {
            if (! $this->disk($file)->delete($this->assertPath($file->path))) {
                throw new RuntimeException('File deletion failed.');
            }
        } catch (Throwable $error) {
            logger()->error('An uncommitted file needs storage cleanup.', ['file' => $file->uuid, 'path' => $file->path, 'error_type' => $error::class]);
        }
    }

    /**
     * Removes a managed file using its recorded storage connection and coordinates with migration writes.
     */
    public function delete(ManagedFile $file): void
    {
        DB::transaction(function () use ($file) {
            $this->lockWrites();
            $file = ManagedFile::query()->lockForUpdate()->find($file->id);
            if ($file === null) {
                return;
            }
            abort_if(DB::table('employee_documents')->where('managed_file_id', $file->id)->exists()
                || DB::table('employees')->where('profile_file_id', $file->id)->exists(), 409, 'The file is still referenced.');
            $file->forceFill(['availability' => 'deleting'])->save();
        });
        $file = ManagedFile::find($file->id);
        if ($file !== null && $file->availability === 'deleting') {
            if (! $this->disk($file)->delete($this->assertPath($file->path))) {
                throw new RuntimeException('The stored file could not be deleted.');
            }
            $file->delete();
        }
    }

    /**
     * Rejects path traversal and unsupported paths before accessing the underlying storage provider.
     */
    public function assertPath(string $path): string
    {
        abort_unless(strlen($path) <= 500 && preg_match('~^[a-zA-Z0-9_. -]+(?:/[a-zA-Z0-9_. -]+)*$~D', $path)
            && ! array_intersect(explode('/', $path), ['.', '..', '']), 422, 'Invalid managed storage path.');

        return $path;
    }

    /**
     * Removes path segments and control characters from an incoming attachment name.
     */
    private function filename(string $filename): string
    {
        $filename = basename(str_replace('\\', '/', $filename));
        $filename = preg_replace('/[\x00-\x1F\x7F]/u', '', $filename) ?? '';

        return Str::limit($filename, 191, '') ?: 'attachment';
    }
}
