<?php

namespace App\Support;

class BlindIndex
{
    /**
     * Produce a deterministic HMAC-SHA256 hash of a value for use as a
     * searchable index alongside an encrypted column.  The value is
     * lower-cased and trimmed so lookups are case- and space-insensitive.
     */
    public static function make(string $value): string
    {
        $key = config('app.key');

        if (str_starts_with($key, 'base64:')) {
            $key = base64_decode(substr($key, 7));
        }

        return hash_hmac('sha256', mb_strtolower(trim($value)), $key);
    }
}
