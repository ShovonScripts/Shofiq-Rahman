<?php

use Illuminate\Support\Facades\Storage;

if (! function_exists('storage_url')) {
    function storage_url(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (filter_var($path, FILTER_VALIDATE_URL)) {
            $scheme = strtolower((string) parse_url($path, PHP_URL_SCHEME));

            return in_array($scheme, ['http', 'https'], true) ? $path : null;
        }

        $path = ltrim($path, '/');
        $path = preg_replace('#^(?:storage/|public/)+#', '', $path);

        return Storage::url($path);
    }
}
