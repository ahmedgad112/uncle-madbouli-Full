<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class MediaUrl
{
    public static function resolve(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (
            str_starts_with($path, 'http://')
            || str_starts_with($path, 'https://')
            || str_starts_with($path, '//')
            || str_starts_with($path, '/images/')
            || str_starts_with($path, 'images/')
        ) {
            return str_starts_with($path, 'images/') ? '/'.$path : $path;
        }

        return Storage::url($path);
    }
}
