<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class PrivateMedia
{
    public static function store(UploadedFile $file, string $name, string $directory): string
    {
        $prefix = Str::limit(Str::slug($name) ?: 'attachment', 100, '');
        $filename = $prefix.'-'.Str::ulid().'.'.($file->guessExtension() ?: 'bin');

        if (! Storage::disk('local')->putFileAs(self::directory($directory), $file, $filename)) {
            throw new RuntimeException('The attachment could not be stored.');
        }

        return $filename;
    }

    public static function path(string $directory, string $filename): string
    {
        abort_unless($filename !== '' && basename($filename) === $filename, 404);

        return self::directory($directory).'/'.$filename;
    }

    public static function download(string $directory, ?string $filename): StreamedResponse
    {
        abort_unless($filename, 404);

        return self::downloadPath(self::path($directory, $filename), $filename);
    }

    public static function downloadPath(string $path, string $filename): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, $filename, ['X-Content-Type-Options' => 'nosniff']);
    }

    private static function directory(string $directory): string
    {
        return 'hrms/'.trim(str_replace('storage/', '', $directory), '/');
    }
}
