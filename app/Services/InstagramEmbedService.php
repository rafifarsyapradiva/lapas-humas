<?php

declare(strict_types=1);

namespace App\Services;

class InstagramEmbedService
{
    /**
     * Domain whitelist resmi Instagram (anti-open-redirect & anti-XSS).
     *
     * @var list<string>
     */
    private const ALLOWED_HOSTS = [
        'instagram.com',
        'www.instagram.com',
    ];

    public const DEFAULT_PROFILE_URL = 'https://www.instagram.com/lapasperempuansemarang/';

    /**
     * Parsing fail-closed URL postingan Instagram menjadi URL kanonik & URL iframe embed resmi.
     * Mengembalikan null jika URL berasal dari domain asing, memiliki kredensial/port, atau format path tidak valid.
     *
     * @return array{
     *     type: 'p'|'reel'|'tv',
     *     shortcode: string,
     *     canonical_url: string,
     *     embed_iframe_url: string
     * }|null
     */
    public function parsePost(?string $rawUrl): ?array
    {
        $parsed = $this->parseAllowedUrl($rawUrl);
        if ($parsed === null) {
            return null;
        }

        if (preg_match('#^/(?:[A-Za-z0-9._]+/)?(p|reel|reels|tv)/([A-Za-z0-9_-]+)/?$#i', $parsed['path'], $matches) !== 1) {
            return null;
        }

        $rawType = strtolower($matches[1]);
        /** @var 'p'|'reel'|'tv' $type */
        $type = $rawType === 'reels' ? 'reel' : $rawType;
        $shortcode = $matches[2];

        return [
            'type' => $type,
            'shortcode' => $shortcode,
            'canonical_url' => "https://www.instagram.com/{$type}/{$shortcode}/",
            'embed_iframe_url' => "https://www.instagram.com/{$type}/{$shortcode}/embed/captioned/",
        ];
    }

    public function isValidPostUrl(?string $rawUrl): bool
    {
        return $this->parsePost($rawUrl) !== null;
    }

    public function embedIframeUrl(?string $rawUrl): ?string
    {
        return $this->parsePost($rawUrl)['embed_iframe_url'] ?? null;
    }

    /**
     * Validasi dan normalisasi URL profil Instagram resmi untuk mencegah open redirect.
     */
    public function normalizeProfileUrl(?string $rawUrl): ?string
    {
        $parsed = $this->parseAllowedUrl($rawUrl);
        if ($parsed === null) {
            return null;
        }

        $username = trim($parsed['path'], '/');
        if ($username === '' || preg_match('/^[A-Za-z0-9._]+$/', $username) !== 1) {
            return null;
        }

        return "https://www.instagram.com/{$username}/";
    }

    /**
     * @return array{host: string, path: string}|null
     */
    private function parseAllowedUrl(?string $rawUrl): ?array
    {
        if (! is_string($rawUrl)) {
            return null;
        }

        $url = trim($rawUrl);
        if (
            $url === ''
            || preg_match('/[\x00-\x1F\x7F\s<>"\'`]/', $url) === 1
            || filter_var($url, FILTER_VALIDATE_URL) === false
        ) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return null;
        }

        // Tolak kredensial URL (user:pass@) dan port non-standar agar tidak dimanfaatkan untuk spoofing host.
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['https', 'http'], true) || ! in_array($host, self::ALLOWED_HOSTS, true)) {
            return null;
        }

        return [
            'host' => $host,
            'path' => (string) ($parts['path'] ?? ''),
        ];
    }
}
