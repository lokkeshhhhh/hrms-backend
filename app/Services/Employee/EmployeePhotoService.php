<?php

namespace App\Services\Employee;

use App\Models\Employee;
use App\Models\ManagedFile;
use App\Services\Storage\ManagedFileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class EmployeePhotoService
{
    public function __construct(private readonly ManagedFileService $files) {}

    /**
     * Stores a private profile photo, links it to the employee, and handles cleanup when the update fails.
     */
    public function upload(Employee $employee, UploadedFile $file, ?int $actor): ManagedFile
    {
        $stored = null;
        try {
            return DB::transaction(function () use ($employee, $file, $actor, &$stored) {
                $employee = Employee::query()->lockForUpdate()->findOrFail($employee->id);
                $stored = $this->files->upload($file, 'employees/'.$employee->uuid.'/profile', $actor);
                $employee->forceFill(['profile_file_id' => $stored->id, 'profile_image' => null])->save();

                return $stored;
            });
        } catch (Throwable $error) {
            if ($stored !== null) {
                $this->files->discard($stored);
            }
            throw $error;
        }
    }

    /**
     * Removes a managed employee photo created by a failed operation.
     */
    public function discard(ManagedFile $file): void
    {
        $this->files->discard($file);
    }

    /**
     * Streams the employee's managed photo or falls back to the legacy profile image file.
     */
    public function download(Employee $employee): StreamedResponse
    {
        if ($employee->profileFile !== null) {
            return $this->files->download($employee->profileFile);
        }
        $name = $employee->profile_image;
        abort_unless(filled($name) && basename($name) === $name, 404);
        $path = base_path('storage/images/employees/'.$name);
        abort_unless(is_file($path), 404);

        return response()->streamDownload(fn () => readfile($path), $name, ['Cache-Control' => 'private, no-store']);
    }
}
