<?php

namespace App\Support;

/**
 * The largest single upload the server will accept, so the browser can warn before sending.
 */
final class UploadLimit
{
    /**
     * Smallest of PHP's upload_max_filesize, post_max_size and the configured media maximum.
     */
    public static function bytes(): int
    {
        return min(
            self::iniBytes('upload_max_filesize'),
            self::iniBytes('post_max_size'),
            (int) config('portfolio.media.max_upload_kb') * 1024,
        );
    }

    /**
     * Convert a php.ini size such as "2M" or "1G" to bytes; unlimited values return PHP_INT_MAX.
     */
    public static function toBytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '0' || $value === '-1') {
            return PHP_INT_MAX;
        }

        return (int) $value * match (strtoupper(substr($value, -1))) {
            'G' => 1073741824,
            'M' => 1048576,
            'K' => 1024,
            default => 1,
        };
    }

    private static function iniBytes(string $key): int
    {
        return self::toBytes((string) ini_get($key));
    }
}
