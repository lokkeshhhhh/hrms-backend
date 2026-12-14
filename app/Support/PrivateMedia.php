<?php

namespace App\Support;

use App\Models\ManagedFile;
use App\Services\Storage\ManagedFileService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PrivateMedia
{
    /**
     * Registers an upload through managed storage and returns the filename expected by legacy callers.
     */
    public static function store(UploadedFile $file, string $name, string $directory): string
    {
        $record = app(ManagedFileService::class)->upload($file, self::directory($directory), auth()->id());

        return basename($record->path);
    }

    /**
     * Builds the private storage path for a legacy directory and a single validated filename.
     */
    public static function path(string $directory, string $filename): string
    {
        abort_unless($filename !== '' && basename($filename) === $filename, 404);

        return self::directory($directory).'/'.$filename;
    }

    /**
     * Streams an attachment keyed by legacy directory and filename.
     */
    public static function download(string $directory, ?string $filename): StreamedResponse
    {
        abort_unless($filename, 404);

        return self::downloadPath(self::path($directory, $filename), $filename);
    }

    /**
     * Uses the file registry when possible and falls back to the private local disk for legacy files.
     */
    public static function downloadPath(string $path, string $filename): StreamedResponse
    {
        $storage = app(ManagedFileService::class);
        $storage->assertPath($path);
        $record = ManagedFile::where('path', $path)->first();
        if ($record !== null) {
            return $storage->download($record);
        }
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, $filename, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }

    /**
     * Maps older storage-relative directory names into the common private HRMS path.
     */
    private static function directory(string $directory): string
    {
        return 'hrms/'.trim(str_replace('storage/', '', $directory), '/');
    }
}
