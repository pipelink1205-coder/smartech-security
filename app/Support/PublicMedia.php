<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Resuelve rutas de archivos subidos a /public (fotos y videos de campaña).
 * Devuelve URL relativa al dominio, versionada por fecha del archivo, o null si no existe.
 */
final class PublicMedia
{
    public const VIDEO_EXTENSIONS = ['mp4', 'webm'];

    public const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

    public static function videoUrl(?string $path): ?string
    {
        return self::url($path, self::VIDEO_EXTENSIONS);
    }

    public static function imageUrl(?string $path): ?string
    {
        return self::url($path, self::IMAGE_EXTENSIONS);
    }

    public static function videoMime(string $url): string
    {
        return str_contains(strtolower($url), '.webm') ? 'video/webm' : 'video/mp4';
    }

    /** @param  list<string>  $extensions */
    private static function url(?string $path, array $extensions): ?string
    {
        $relative = ltrim(str_replace('\\', '/', trim((string) $path)), '/');

        if ($relative === '' || str_contains($relative, '..')) {
            return null;
        }

        $extension = strtolower(pathinfo($relative, PATHINFO_EXTENSION));
        if (! in_array($extension, $extensions, true)) {
            return null;
        }

        $absolute = public_path($relative);
        if (! is_file($absolute)) {
            return null;
        }

        return '/'.$relative.'?v='.(filemtime($absolute) ?: 0);
    }
}
