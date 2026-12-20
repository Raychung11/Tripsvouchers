<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Small file-based rate limiter (no database table needed).
 *
 * Each bucket+key pair keeps a list of hit timestamps in
 * storage/ratelimit/. Old hits outside the window are dropped on every
 * check. The storage/ folder is blocked from the web by .htaccess.
 *
 *   if (RateLimit::tooMany('login', $ip, 5, 900)) { ... }
 *   RateLimit::hit('login', $ip, 900);
 *   RateLimit::clear('login', $ip);   // e.g. after a successful login
 */
class RateLimit
{
    /** True when $key already has $max or more hits in the last $window seconds. */
    public static function tooMany(string $bucket, string $key, int $max, int $window): bool
    {
        return count(self::hits($bucket, $key, $window)) >= $max;
    }

    /** Record one hit. Returns the number of hits in the window, including this one. */
    public static function hit(string $bucket, string $key, int $window): int
    {
        $file = self::file($bucket, $key);
        if ($file === null) {
            return 0;
        }
        if (mt_rand(1, 200) === 1) {
            self::cleanup();
        }
        $fh = @fopen($file, 'c+');
        if (!$fh) {
            return 0;
        }
        try {
            flock($fh, LOCK_EX);
            $hits = self::prune(self::read($fh), $window);
            $hits[] = time();
            ftruncate($fh, 0);
            rewind($fh);
            fwrite($fh, json_encode($hits));
            fflush($fh);
            return count($hits);
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    /** Forget all hits for this key. */
    public static function clear(string $bucket, string $key): void
    {
        $file = self::file($bucket, $key);
        if ($file !== null && is_file($file)) {
            @unlink($file);
        }
    }

    /** The visitor's IP address, as the web server sees it (proxy headers are not trusted). */
    public static function ip(): string
    {
        return (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    }

    private static function hits(string $bucket, string $key, int $window): array
    {
        $file = self::file($bucket, $key);
        if ($file === null || !is_file($file)) {
            return [];
        }
        $fh = @fopen($file, 'r');
        if (!$fh) {
            return [];
        }
        try {
            flock($fh, LOCK_SH);
            return self::prune(self::read($fh), $window);
        } finally {
            flock($fh, LOCK_UN);
            fclose($fh);
        }
    }

    private static function read($fh): array
    {
        rewind($fh);
        $data = json_decode((string) stream_get_contents($fh), true);
        return is_array($data) ? array_values(array_filter($data, 'is_int')) : [];
    }

    private static function prune(array $hits, int $window): array
    {
        $cutoff = time() - $window;
        return array_values(array_filter($hits, static fn (int $t) => $t > $cutoff));
    }

    /** Delete counter files untouched for a day. */
    private static function cleanup(): void
    {
        $cutoff = time() - 86400;
        foreach (glob(SLV_ROOT . '/storage/ratelimit/*.json') ?: [] as $f) {
            if (@filemtime($f) < $cutoff) {
                @unlink($f);
            }
        }
    }

    private static function file(string $bucket, string $key): ?string
    {
        $dir = SLV_ROOT . '/storage/ratelimit';
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            return null;
        }
        $bucket = preg_replace('/[^a-z0-9_-]/', '', strtolower($bucket)) ?: 'misc';
        return $dir . '/' . $bucket . '-' . hash('sha256', $key) . '.json';
    }
}
