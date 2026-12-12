<?php

namespace App\Services\Employee;

use App\Support\LegacyImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

final class EmployeePhotoService
{
    public function storeMedia(UploadedFile $file): string
    {
        $directory = 'storage/images/employees';
        File::ensureDirectoryExists($directory);
        $filename = Str::ulid().'.'.$file->extension();
        LegacyImage::make($file->getRealPath())->save($directory.'/'.$filename);

        return $filename;
    }

    public function delete(string $filename): void
    {
        if (basename($filename) === $filename) {
            File::delete('storage/images/employees/'.$filename);
        }
    }
}
