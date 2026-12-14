<?php

namespace App\Support;

use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

final class LegacyImage
{
    /**
     * Decodes a local image with GD for callers that still prepare images through the legacy helper.
     */
    public static function make(string $path): ImageInterface
    {
        return (new ImageManager(new Driver))->read($path);
    }
}
