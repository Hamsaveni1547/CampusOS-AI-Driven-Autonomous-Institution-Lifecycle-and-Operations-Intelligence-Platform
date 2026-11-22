<?php

namespace App\Support;

/**
 * The largest file this server accepts, from PHP's upload_max_filesize and post_max_size. Upload boxes show the
 * smaller of this and their own limit, so a user is never promised a size the server will refuse.
 */
final class UploadLimit
{
    public static function kb(?int $wanted = null): int
    {
        $server = (int) floor(min(self::bytes((string) ini_get('upload_max_filesize')), self::bytes((string) ini_get('post_max_size'))) / 1024);

        return $wanted === null ? $server : min($wanted, $server);
    }

    public static function label(int $kb): string
    {
        return $kb >= 1024 ? rtrim(rtrim(number_format($kb / 1024, 1), '0'), '.').' MB' : $kb.' KB';
    }

    private static function bytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '0' || $value === '-1') {
            return PHP_INT_MAX;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }
}
