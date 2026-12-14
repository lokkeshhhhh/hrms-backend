<?php

namespace App\Services\Storage;

use App\Jobs\ProcessStorageMigration;
use App\Models\ManagedFile;
use App\Models\StorageConnection;
use App\Models\StorageMigration;
use App\Models\StorageMigrationItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

final class StorageMigrationService
{
    private const OPEN = ['queued', 'running', 'blocked'];

    private const CHUNK = 5;

    public const RETENTION_DAYS = 30;

    public function __construct(
        private readonly StorageConnectionService $connections,
        private readonly ManagedFileService $files,
    ) {}

    /**
     * Checks destination access, file availability, and path conflicts before a storage migration can start.
     */
    public function preflight(StorageConnection $destination): array
    {
        $issues = [];
        $destDisk = null;
        if (StorageMigration::whereIn('status', self::OPEN)->exists()) {
            $issues[] = ['type' => 'migration_in_progress'];
        }
        if (! $this->connections->test($destination)) {
            $issues[] = ['type' => 'destination_unavailable'];
        } else {
            $destDisk = $this->connections->disk($destination);
        }
        $sources = StorageConnection::where('id', '!=', $destination->id)
            ->whereIn('id', ManagedFile::select('storage_connection_id')->distinct())->get()->keyBy('id');
        foreach ($sources as $source) {
            if (! $this->connections->test($source)) {
                $issues[] = ['type' => 'source_unavailable', 'connection' => $source->uuid];
            }
        }
        $query = ManagedFile::where('storage_connection_id', '!=', $destination->id);
        $totals = (clone $query)->selectRaw('count(*) as files, coalesce(sum(size_bytes), 0) as bytes')->first();
        if ($destination->provider === 'local') {
            $space = disk_free_space(config('filesystems.disks.local.root'));
            if ($space === false || $space < $totals->bytes) {
                $issues[] = ['type' => 'insufficient_local_space'];
            }
        }
        $unregistered = DB::table('employee_documents')->whereNull('managed_file_id')->whereNotNull('file_path')->count()
            + DB::table('employees')->whereNull('profile_file_id')->whereNotNull('profile_image')->count();
        if ($unregistered > 0) {
            $issues[] = ['type' => 'legacy_files_require_registration', 'count' => $unregistered];
        }
        $unresolved = 0;
        $sourceDisks = [];
        foreach ($query->lazyById(200) as $file) {
            $failure = null;
            try {
                $source = $sources->get($file->storage_connection_id);
                $sourceDisk = $sourceDisks[$source->id] ??= $this->connections->disk($source);
                if ($file->availability !== 'available' || ! $sourceDisk->exists($file->path)) {
                    $failure = 'source_file_unavailable';
                } elseif ($sourceDisk->size($file->path) !== $file->size_bytes) {
                    $failure = 'source_size_mismatch';
                } else {
                    $probe = $sourceDisk->readStream($file->path);
                    if (! is_resource($probe)) {
                        $failure = 'source_file_unavailable';
                    } else {
                        fclose($probe);
                    }
                }
                if ($failure === null && $destDisk !== null && $destDisk->exists($file->path)
                    && (! $this->retainedCopy($file, $destination->id)
                        || $this->files->checksum($destDisk, $file->path) !== $file->sha256)) {
                    $failure = 'destination_path_conflict';
                }
            } catch (Throwable) {
                $failure = 'file_inaccessible';
            }
            if ($failure !== null) {
                $unresolved++;
                if ($unresolved <= 100) {
                    $issues[] = ['type' => $failure, 'file' => $file->uuid];
                }
            }
        }

        return ['can_start' => $issues === [], 'file_count' => (int) $totals->files, 'bytes' => (int) $totals->bytes,
            'unresolved_count' => $unresolved, 'issues' => $issues];
    }

    /**
     * Creates the migration job after preflight and checks for another unfinished storage migration.
     */
    public function start(StorageConnection $destination, User $actor): StorageMigration
    {
        $check = $this->preflight($destination);
        abort_unless($check['can_start'], 422, 'Resolve the storage preflight issues before starting a migration.');

        return DB::transaction(function () use ($destination, $actor) {
            $this->files->lockWrites(exclusive: true);
            abort_if(StorageMigration::whereIn('status', self::OPEN)->exists(), 409, 'A storage migration is already open.');
            $migration = new StorageMigration;
            $migration->forceFill(['destination_id' => $destination->id, 'started_by' => $actor->id, 'status' => 'queued'])->save();
            $this->audit($migration, $actor, 'started');
            ProcessStorageMigration::dispatch($migration->id)->afterCommit();

            return $migration;
        });
    }

    /**
     * Transfers available managed files and reconciles late writes before switching the active upload connection.
     */
    public function run(int $id): void
    {
        $migration = StorageMigration::with('destination')->whereIn('status', ['queued', 'running'])->find($id);
        if ($migration === null) {
            return;
        }
        StorageMigration::whereKey($id)->where('status', 'queued')->update(['status' => 'running']);
        $pending = ManagedFile::where('storage_connection_id', '!=', $migration->destination_id)
            ->whereNotIn('availability', ['deleting'])->orderBy('id')->limit(self::CHUNK)->get();
        foreach ($pending as $file) {
            if (! $this->transfer($migration, $file)) {
                return;
            }
        }

        DB::transaction(function () use ($id) {
            $migration = StorageMigration::query()->lockForUpdate()->findOrFail($id);
            if ($migration->status !== 'running') {
                return;
            }
            $this->files->lockWrites(exclusive: true);
            if (ManagedFile::where('storage_connection_id', '!=', $migration->destination_id)->exists()) {
                $migration->touch();
                ProcessStorageMigration::dispatch($id)->delay(now()->addSeconds(2))->afterCommit();

                return;
            }
            StorageConnection::where('active', true)->whereKeyNot($migration->destination_id)->update(['active' => false]);
            StorageConnection::whereKey($migration->destination_id)->update(['active' => true]);
            $migration->forceFill(['status' => 'completed', 'finished_at' => now()])->save();
        });
    }

    /**
     * Stops an open migration while preserving the locations already recorded for verified files.
     */
    public function cancel(StorageMigration $migration, User $actor): void
    {
        DB::transaction(function () use ($migration, $actor) {
            $migration = StorageMigration::query()->lockForUpdate()->findOrFail($migration->id);
            abort_unless(in_array($migration->status, self::OPEN, true), 409, 'This migration is closed.');
            $migration->forceFill(['status' => 'cancelled', 'finished_at' => now()])->save();
            $this->audit($migration, $actor, 'cancelled');
        });
    }

    /**
     * Queues the same migration again after an operator addresses its outstanding errors.
     */
    public function retry(StorageMigration $migration, User $actor): void
    {
        DB::transaction(function () use ($migration, $actor) {
            $migration = StorageMigration::query()->lockForUpdate()->findOrFail($migration->id);
            abort_unless(in_array($migration->status, self::OPEN, true), 409, 'This migration is closed. Start a new transfer for remaining files.');
            $migration->forceFill(['status' => 'queued'])->save();
            $this->audit($migration, $actor, 'retried');
            ProcessStorageMigration::dispatch($migration->id)->afterCommit();
        });
    }

    /**
     * Deletes a retained source copy only after verifying the destination and the retention period.
     */
    public function cleanup(StorageMigration $migration, StorageMigrationItem $item, User $actor): void
    {
        DB::transaction(function () use ($migration, $item, $actor) {
            $migration = StorageMigration::query()->lockForUpdate()->findOrFail($migration->id);
            $this->files->lockWrites(exclusive: true);
            abort_if(StorageMigration::whereIn('status', self::OPEN)->exists(), 409, 'Source cleanup is unavailable during a migration.');
            $item = $migration->items()->lockForUpdate()->findOrFail($item->id);
            if ($item->cleaned_at !== null) {
                return;
            }
            abort_unless($migration->status === 'completed' && $item->status === 'transferred' && $item->transferred_at !== null
                && $item->transferred_at->lte(now()->subDays(self::RETENTION_DAYS)), 422, 'The verified source copy is still in retention.');

            $current = ManagedFile::where('path', $item->path)->lockForUpdate()->first();
            abort_if($current !== null && $current->storage_connection_id === $item->source_id, 409, 'The source is the file’s current storage location.');
            if ($current !== null) {
                abort_unless($current->availability === 'available' && $current->sha256 === $item->sha256
                    && $this->files->checksum($this->files->disk($current), $current->path) === $current->sha256, 409, 'The current copy could not be verified.');
            }
            $disk = $this->connections->disk($item->source);
            if ($disk->exists($item->path)) {
                abort_unless($this->files->checksum($disk, $item->path) === $item->sha256, 409, 'The retained source copy changed.');
                abort_unless($disk->delete($item->path), 502, 'The retained source copy could not be deleted.');
            }
            $item->forceFill(['cleaned_at' => now()])->save();
            activity('storage')->performedOn($migration)->causedBy($actor)->event('source_cleaned')
                ->withProperties(['item' => $item->uuid])->log('Verified storage source deleted');
        });
    }

    /**
     * Copies and verifies one file, records the result, and switches its managed location after verification.
     */
    private function transfer(StorageMigration $migration, ManagedFile $file): bool
    {
        $item = $migration->items()->where('path', $file->path)->first();
        if ($item === null) {
            $item = new StorageMigrationItem;
            $item->forceFill(['storage_migration_id' => $migration->id, 'path' => $file->path,
                'managed_file_id' => $file->id, 'source_id' => $file->storage_connection_id,
                'sha256' => $file->sha256, 'size_bytes' => $file->size_bytes])->save();
            $item->refresh();
        }

        try {
            if ($item->status === 'pending') {
                $destinationDisk = $this->connections->disk($migration->destination);
                if ($destinationDisk->exists($file->path) && ! $this->retainedCopy($file, $migration->destination_id)) {
                    throw new RuntimeException('destination_path_conflict');
                }
                $item->forceFill(['status' => 'copying'])->save();
            }

            return DB::transaction(function () use ($migration, $item, $file) {
                $currentMigration = StorageMigration::query()->lockForUpdate()->findOrFail($migration->id);
                if ($currentMigration->status !== 'running') {
                    return false;
                }
                $file = ManagedFile::query()->lockForUpdate()->find($file->id);
                if ($file === null || $file->storage_connection_id === $migration->destination_id || $file->availability === 'deleting') {
                    return true;
                }
                $item->forceFill([
                    'managed_file_id' => $file->id, 'source_id' => $file->storage_connection_id,
                    'sha256' => $file->sha256, 'size_bytes' => $file->size_bytes,
                ])->save();
                $source = $this->files->disk($file);
                $destination = $this->connections->disk($migration->destination);
                $path = $file->path;
                $hash = $file->sha256;
                if ($file->availability !== 'available' || $source->size($path) !== $file->size_bytes
                    || $this->files->checksum($source, $path) !== $hash) {
                    throw new RuntimeException('source_integrity_failed');
                }
                if ($destination->exists($path)) {
                    if (! $this->retainedCopy($file, $migration->destination_id) && $item->status === 'pending') {
                        throw new RuntimeException('destination_path_conflict');
                    }
                } else {
                    $stream = $source->readStream($path);
                    if (! is_resource($stream)) {
                        throw new RuntimeException('source_stream_failed');
                    }
                    try {
                        $this->connections->write($migration->destination, $destination, $path, $stream);
                    } finally {
                        fclose($stream);
                    }
                }
                if ($destination->size($path) !== $file->size_bytes || $this->files->checksum($destination, $path) !== $hash) {
                    throw new RuntimeException('destination_integrity_failed');
                }
                if ($this->files->checksum($source, $path) !== $hash) {
                    throw new RuntimeException('source_changed_during_transfer');
                }
                $file->forceFill(['storage_connection_id' => $migration->destination_id])->save();
                $item->forceFill(['status' => 'transferred', 'failure' => null, 'transferred_at' => now()])->save();

                return true;
            });
        } catch (Throwable $error) {
            $known = ['source_integrity_failed', 'destination_path_conflict', 'source_stream_failed',
                'destination_integrity_failed', 'source_changed_during_transfer'];
            $category = in_array($error->getMessage(), $known, true) ? $error->getMessage() : 'storage_transfer_failed';
            DB::transaction(function () use ($migration, $item, $category) {
                $current = StorageMigration::query()->lockForUpdate()->findOrFail($migration->id);
                if ($current->status === 'running') {
                    $item->forceFill(['failure' => $category])->save();
                    $current->forceFill(['status' => 'blocked'])->save();
                }
            });
            logger()->warning('Managed storage transfer blocked.', ['migration' => $migration->uuid, 'item' => $item->uuid, 'failure' => $category]);

            return false;
        }
    }

    /**
     * Finds a previously verified copy at the destination so a migration can reuse it safely.
     */
    private function retainedCopy(ManagedFile $file, int $connectionId): bool
    {
        return StorageMigrationItem::query()->where('source_id', $connectionId)->where('path', $file->path)
            ->where('sha256', $file->sha256)->where('status', 'transferred')->whereNull('cleaned_at')->exists();
    }

    /**
     * Records the requesting operator and the migration event in the storage audit trail.
     */
    private function audit(StorageMigration $migration, User $actor, string $event): void
    {
        activity('storage')->performedOn($migration)->causedBy($actor)->event($event)->log('Storage migration '.$event);
    }
}
