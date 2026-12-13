<?php

namespace App\Console\Commands;

use App\Models\Employee;
use App\Models\EmployeeDocument;
use App\Models\ManagedFile;
use App\Services\Storage\ManagedFileService;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

final class RegisterManagedFiles extends Command
{
    protected $signature = 'storage:register-legacy';

    protected $description = 'Register existing employee and private business attachments without deleting source files';

    public function handle(ManagedFileService $files): int
    {
        $issues = 0;
        foreach (EmployeeDocument::withTrashed()->without('managedFile')->whereNotNull('file_path')
            ->where(fn ($query) => $query->whereNull('managed_file_id')->orWhereHas('managedFile', fn ($files) => $files->where('availability', 'missing')))
            ->lazyById() as $document) {
            $this->register(function () use ($document, $files) {
                $file = $files->importLocal($document->file_path, $document->getRawOriginal('file_name'), $document->getRawOriginal('mime_type'));
                $document->forceFill(['managed_file_id' => $file->id])->save();

                return $file;
            }, 'employee document '.$document->uuid, $issues);
        }
        foreach (Employee::withTrashed()->whereNull('profile_file_id')->whereNotNull('profile_image')->lazyById() as $employee) {
            $this->register(function () use ($employee, $files) {
                $path = base_path('storage/images/employees/'.basename($employee->profile_image));
                if (! is_file($path)) {
                    return null;
                }

                return $files->upload(new UploadedFile($path, basename($path), test: true), 'employees/'.$employee->uuid.'/profile');
            }, 'employee photo '.$employee->uuid, $issues, $employee);
        }
        $attachments = [
            ['responses', 'resume', 'hrms/files/resumes'],
            ['responses', 'portfolio', 'hrms/files/portfolio'],
            ['tickets', 'file', 'hrms/images/ticket'],
            ['ticket_replies', 'file', 'hrms/images/ticket'],
            ['leaves', 'attachment', 'hrms/files/leaves'],
        ];
        foreach ($attachments as [$table, $field, $directory]) {
            if (! Schema::hasColumn($table, $field)) {
                continue;
            }
            foreach (DB::table($table)->select('id', $field)->whereNotNull($field)->lazyById() as $row) {
                $this->register(fn () => $files->importLocal(
                    $directory.'/'.basename($row->{$field}), basename($row->{$field}), 'application/octet-stream',
                ), $table.' attachment '.$row->id, $issues);
            }
        }

        $this->info($issues.' files require attention.');

        return $issues > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function register(callable $register, string $name, int &$issues, ?Employee $employee = null): void
    {
        try {
            $file = DB::transaction(function () use ($register, $employee): ?ManagedFile {
                $file = $register();
                if ($employee !== null && $file !== null) {
                    $employee->forceFill(['profile_file_id' => $file->id])->save();
                }

                return $file;
            });
            if ($file === null || $file->availability !== 'available') {
                $issues++;
                $this->warn('Missing '.$name);
            }
        } catch (Throwable $error) {
            $issues++;
            $this->warn('Could not register '.$name.' ('.$error::class.').');
        }
    }
}
