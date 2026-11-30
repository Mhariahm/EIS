<?php

namespace App\Support;

class YouTube
{
    /**
     * Extrait l'identifiant d'une vidéo à partir de son adresse ou de son identifiant.
     */
    public static function idFrom(?string $value): ?string
    {
        $value = trim((string) $value);

        if (self::isValidId($value)) {
            return $value;
        }

        $url = parse_url($value);

        if (! is_array($url) || ! in_array($url['scheme'] ?? null, ['http', 'https'], true)) {
            return null;
        }

        $host = preg_replace('/^(www|m)\./', '', strtolower($url['host'] ?? ''));
        $path = trim($url['path'] ?? '', '/');
        parse_str($url['query'] ?? '', $query);

        $id = match (true) {
            $host === 'youtu.be' => $path,
            ! in_array($host, ['youtube.com', 'youtube-nocookie.com'], true) => null,
            $path === 'watch' => $query['v'] ?? null,
            (bool) preg_match('~^(?:embed|shorts|live)/([^/]+)$~', $path, $match) => $match[1],
            default => null,
        };

        return is_string($id) && self::isValidId($id) ? $id : null;
    }

    public static function isValidId(?string $id): bool
    {
        return preg_match('/\A[A-Za-z0-9_-]{11}\z/', (string) $id) === 1;
    }

    public static function embedUrl(string $id): string
    {
        return 'https://www.youtube-nocookie.com/embed/'.$id;
    }
}
