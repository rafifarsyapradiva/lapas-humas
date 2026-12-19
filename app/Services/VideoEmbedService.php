<?php

declare(strict_types=1);

namespace App\Services;

class VideoEmbedService
{
    /**
     * Domain whitelist resmi untuk embed YouTube (PRD Bagian 9).
     *
     * @var list<string>
     */
    private const YOUTUBE_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'youtu.be',
        'youtube-nocookie.com',
        'www.youtube-nocookie.com',
    ];

    /**
     * Domain whitelist resmi untuk embed Vimeo (PRD Bagian 9).
     *
     * @var list<string>
     */
    private const VIMEO_HOSTS = [
        'vimeo.com',
        'www.vimeo.com',
        'player.vimeo.com',
    ];

    /**
     * Domain whitelist resmi untuk embed video Instagram (Reels / Post / TV).
     *
     * @var list<string>
     */
    private const INSTAGRAM_HOSTS = [
        'instagram.com',
        'www.instagram.com',
        'm.instagram.com',
    ];

    /**
     * Segmen path terlarang agar tidak salah terbaca sebagai shortcode Instagram.
     *
     * @var list<string>
     */
    private const INSTAGRAM_RESERVED_SHORTCODES = [
        'embed',
        'captioned',
    ];

    /**
     * Prefix route sistem Instagram yang bukan username akun.
     *
     * @var list<string>
     */
    private const INSTAGRAM_RESERVED_PREFIXES = [
        'share',
        'stories',
        'explore',
        'accounts',
        'direct',
        'legal',
        'about',
        'developer',
        'api',
        'p',
        'reel',
        'reels',
        'tv',
    ];

    /**
     * Periksa apakah URL video berasal dari domain whitelist YouTube/Vimeo/Instagram yang valid.
     */
    public function isValid(?string $rawUrl): bool
    {
        return $this->normalize($rawUrl) !== null;
    }

    /**
     * Normalisasi URL tonton/bagikan/embed YouTube, Vimeo, atau Instagram menjadi URL iframe bersih dan aman.
     * Mengembalikan null untuk skema berbahaya (javascript:, data:), HTML/script, atau domain asing.
     */
    public function normalize(?string $rawUrl): ?string
    {
        $youtubeId = $this->extractYoutubeId($rawUrl);
        if ($youtubeId !== null) {
            return "https://www.youtube-nocookie.com/embed/{$youtubeId}?rel=0";
        }

        $vimeoId = $this->extractVimeoId($rawUrl);
        if ($vimeoId !== null) {
            return "https://player.vimeo.com/video/{$vimeoId}";
        }

        $instagram = $this->extractInstagramPost($rawUrl);
        if ($instagram !== null) {
            return "https://www.instagram.com/{$instagram['type']}/{$instagram['shortcode']}/embed/";
        }

        return null;
    }

    /**
     * Normalisasi URL embed YouTube/Vimeo/Instagram untuk Facade Video Player
     * setelah tombol Play diklik pengunjung (FR-05).
     */
    public function autoplayEmbedUrl(?string $rawUrl): ?string
    {
        $youtubeId = $this->extractYoutubeId($rawUrl);
        if ($youtubeId !== null) {
            return "https://www.youtube-nocookie.com/embed/{$youtubeId}?rel=0&autoplay=1";
        }

        $vimeoId = $this->extractVimeoId($rawUrl);
        if ($vimeoId !== null) {
            return "https://player.vimeo.com/video/{$vimeoId}?autoplay=1";
        }

        $instagram = $this->extractInstagramPost($rawUrl);
        if ($instagram !== null) {
            // Embed Instagram tidak mendukung parameter ?autoplay=1 secara resmi.
            return "https://www.instagram.com/{$instagram['type']}/{$instagram['shortcode']}/embed/";
        }

        return null;
    }

    /**
     * Kembalikan URL tonton eksternal kanonik yang aman (bebas open-redirect) untuk tautan fallback.
     */
    public function externalUrl(?string $rawUrl): ?string
    {
        $youtubeId = $this->extractYoutubeId($rawUrl);
        if ($youtubeId !== null) {
            return "https://www.youtube.com/watch?v={$youtubeId}";
        }

        $vimeoId = $this->extractVimeoId($rawUrl);
        if ($vimeoId !== null) {
            return "https://vimeo.com/{$vimeoId}";
        }

        $instagram = $this->extractInstagramPost($rawUrl);
        if ($instagram !== null) {
            return "https://www.instagram.com/{$instagram['type']}/{$instagram['shortcode']}/";
        }

        return null;
    }

    /**
     * Inspeksi lengkap URL video tervalidasi beserta provider, tautan eksternal, dan fallback thumbnail.
     *
     * @return array{
     *     provider: 'youtube'|'vimeo'|'instagram',
     *     provider_label: 'YouTube'|'Vimeo'|'Instagram',
     *     video_id: string,
     *     embed_url: string,
     *     external_url: string,
     *     fallback_thumbnail_url: ?string
     * }|null
     */
    public function inspect(?string $rawUrl): ?array
    {
        $youtubeId = $this->extractYoutubeId($rawUrl);
        if ($youtubeId !== null) {
            return [
                'provider' => 'youtube',
                'provider_label' => 'YouTube',
                'video_id' => $youtubeId,
                'embed_url' => "https://www.youtube-nocookie.com/embed/{$youtubeId}?rel=0",
                'external_url' => "https://www.youtube.com/watch?v={$youtubeId}",
                'fallback_thumbnail_url' => "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg",
            ];
        }

        $vimeoId = $this->extractVimeoId($rawUrl);
        if ($vimeoId !== null) {
            return [
                'provider' => 'vimeo',
                'provider_label' => 'Vimeo',
                'video_id' => $vimeoId,
                'embed_url' => "https://player.vimeo.com/video/{$vimeoId}",
                'external_url' => "https://vimeo.com/{$vimeoId}",
                'fallback_thumbnail_url' => null,
            ];
        }

        $instagram = $this->extractInstagramPost($rawUrl);
        if ($instagram !== null) {
            return [
                'provider' => 'instagram',
                'provider_label' => 'Instagram',
                'video_id' => $instagram['shortcode'],
                'embed_url' => "https://www.instagram.com/{$instagram['type']}/{$instagram['shortcode']}/embed/",
                'external_url' => "https://www.instagram.com/{$instagram['type']}/{$instagram['shortcode']}/",
                'fallback_thumbnail_url' => null,
            ];
        }

        return null;
    }

    /**
     * Deteksi nama platform video yang tervalidasi ('youtube', 'vimeo', atau 'instagram').
     */
    public function detectProvider(?string $rawUrl): ?string
    {
        if ($this->extractYoutubeId($rawUrl) !== null) {
            return 'youtube';
        }

        if ($this->extractVimeoId($rawUrl) !== null) {
            return 'vimeo';
        }

        if ($this->extractInstagramPost($rawUrl) !== null) {
            return 'instagram';
        }

        return null;
    }

    /**
     * Kembalikan URL thumbnail fallback aman untuk YouTube (null untuk Vimeo/Instagram/URL tidak valid).
     */
    public function fallbackThumbnailUrl(?string $rawUrl): ?string
    {
        $youtubeId = $this->extractYoutubeId($rawUrl);

        return $youtubeId !== null
            ? "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg"
            : null;
    }

    public function extractYoutubeId(?string $rawUrl): ?string
    {
        $parsed = $this->parseWhitelistedUrl($rawUrl, self::YOUTUBE_HOSTS);
        if ($parsed === null) {
            return null;
        }

        $host = $parsed['host'];
        $path = trim($parsed['path'], '/');
        $candidate = null;

        if ($host === 'youtu.be') {
            $segments = explode('/', $path);
            $candidate = $segments[0] ?? null;
        } elseif ($path === 'watch') {
            parse_str($parsed['query'], $queryParams);
            $candidate = is_string($queryParams['v'] ?? null) ? $queryParams['v'] : null;
        } elseif (preg_match('#^(?:embed|shorts|live)/([A-Za-z0-9_-]{11})(?:/.*)?$#', $path, $matches) === 1) {
            $candidate = $matches[1];
        }

        if (! is_string($candidate) || preg_match('/^[A-Za-z0-9_-]{11}$/', $candidate) !== 1) {
            return null;
        }

        return $candidate;
    }

    public function extractVimeoId(?string $rawUrl): ?string
    {
        $parsed = $this->parseWhitelistedUrl($rawUrl, self::VIMEO_HOSTS);
        if ($parsed === null) {
            return null;
        }

        $path = trim($parsed['path'], '/');

        if (
            preg_match(
                '#^(?:(?:video|manage/videos|channels/[A-Za-z0-9_-]+|groups/[A-Za-z0-9_-]+/videos)/)?(\d{4,15})(?:/[A-Za-z0-9_-]+)?$#',
                $path,
                $matches
            ) !== 1
        ) {
            return null;
        }

        return $matches[1];
    }

    /**
     * Ekstrak tipe unggahan ('p'|'reel'|'tv') dan shortcode Instagram secara fail-closed & idempoten.
     *
     * @return array{type: 'p'|'reel'|'tv', shortcode: string}|null
     */
    public function extractInstagramPost(?string $rawUrl): ?array
    {
        $parsed = $this->parseWhitelistedUrl($rawUrl, self::INSTAGRAM_HOSTS);
        if ($parsed === null) {
            return null;
        }

        $path = trim($parsed['path'], '/');

        if (
            preg_match(
                '#^(?:([A-Za-z0-9._]+)/)?(p|reel|reels|tv)/([A-Za-z0-9_-]{5,64})(?:/embed(?:/captioned)?)?$#i',
                $path,
                $matches
            ) !== 1
        ) {
            return null;
        }

        $prefix = strtolower($matches[1]);
        if ($prefix !== '' && in_array($prefix, self::INSTAGRAM_RESERVED_PREFIXES, true)) {
            return null;
        }

        $rawType = strtolower($matches[2]);
        /** @var 'p'|'reel'|'tv' $type */
        $type = $rawType === 'reels' ? 'reel' : $rawType;
        $shortcode = $matches[3];

        if (in_array(strtolower($shortcode), self::INSTAGRAM_RESERVED_SHORTCODES, true)) {
            return null;
        }

        return [
            'type' => $type,
            'shortcode' => $shortcode,
        ];
    }

    /**
     * Parsing fail-closed untuk memastikan skema, host exact-match, dan struktur URL bebas injeksi.
     *
     * @param  list<string>  $allowedHosts
     * @return array{host: string, path: string, query: string}|null
     */
    private function parseWhitelistedUrl(?string $rawUrl, array $allowedHosts): ?array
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

        // Tolak kredensial URL atau port non-standar agar tidak dimanfaatkan untuk spoofing host/SSRF.
        if (isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['https', 'http'], true) || ! in_array($host, $allowedHosts, true)) {
            return null;
        }

        return [
            'host' => $host,
            'path' => (string) ($parts['path'] ?? ''),
            'query' => (string) ($parts['query'] ?? ''),
        ];
    }
}
