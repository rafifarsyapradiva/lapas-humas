<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PublishStatus;
use Database\Factories\VideoFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Video extends Model
{
    /** @use HasFactory<VideoFactory> */
    use HasFactory;

    private const YOUTUBE_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'youtu.be',
        'youtube-nocookie.com',
        'www.youtube-nocookie.com',
    ];

    private const VIMEO_HOSTS = [
        'vimeo.com',
        'www.vimeo.com',
        'player.vimeo.com',
    ];

    /**
     * @var list<string>
     */
    protected $fillable = [
        'title',
        'slug',
        'category_label',
        'embed_url',
        'thumbnail_path',
        'duration',
        'creator_role',
        'synopsis',
        'is_featured',
        'status',
        'is_cleared_for_public',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_featured' => 'boolean',
            'status' => PublishStatus::class,
            'is_cleared_for_public' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * Lapisan pengaman etika publikasi: hanya video published DAN lolos izin publik.
     *
     * @param  Builder<Video>  $query
     * @return Builder<Video>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where($query->qualifyColumn('status'), PublishStatus::Published->value)
            ->where($query->qualifyColumn('is_cleared_for_public'), true);
    }

    /**
     * Filter khusus video unggulan utama.
     *
     * @param  Builder<Video>  $query
     * @return Builder<Video>
     */
    public function scopeFeatured(Builder $query): Builder
    {
        return $query->where($query->qualifyColumn('is_featured'), true);
    }

    /**
     * Urutkan video unggulan terlebih dahulu, lalu urutan admin dan terbaru.
     *
     * @param  Builder<Video>  $query
     * @return Builder<Video>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc($query->qualifyColumn('is_featured'))
            ->orderBy($query->qualifyColumn('sort_order'))
            ->orderByDesc($query->qualifyColumn('id'));
    }

    public function isPublished(): bool
    {
        return $this->status === PublishStatus::Published && $this->is_cleared_for_public;
    }

    /**
     * URL iframe embed yang tervalidasi whitelist YouTube/Vimeo (fail-closed terhadap XSS/domain asing).
     *
     * @return Attribute<?string, never>
     */
    protected function embedSrc(): Attribute
    {
        return Attribute::make(
            get: fn (): ?string => self::normalizeEmbedUrl($this->embed_url),
        );
    }

    /**
     * URL thumbnail video: prioritaskan file lokal WebP, fallback aman ke thumbnail YouTube bila tersedia.
     *
     * @return Attribute<?string, never>
     */
    protected function thumbnailUrl(): Attribute
    {
        return Attribute::make(
            get: function (): ?string {
                if (is_string($this->thumbnail_path) && trim($this->thumbnail_path) !== '') {
                    $trimmed = trim($this->thumbnail_path);
                    if (Str::startsWith($trimmed, ['http://', 'https://'])) {
                        return $trimmed;
                    }

                    return Storage::disk((string) config('media.disk', 'public'))->url(ltrim($trimmed, '/'));
                }

                $youtubeId = self::extractYoutubeId($this->embed_url);

                return $youtubeId !== null
                    ? "https://i.ytimg.com/vi/{$youtubeId}/hqdefault.jpg"
                    : null;
            },
        );
    }

    /**
     * Normalisasi URL tonton/embed YouTube & Vimeo menjadi URL iframe aman.
     * Mengembalikan null untuk skema berbahaya atau domain di luar whitelist (PRD Bagian 9).
     */
    public static function normalizeEmbedUrl(?string $rawUrl): ?string
    {
        $youtubeId = self::extractYoutubeId($rawUrl);
        if ($youtubeId !== null) {
            return "https://www.youtube-nocookie.com/embed/{$youtubeId}?rel=0";
        }

        $vimeoId = self::extractVimeoId($rawUrl);
        if ($vimeoId !== null) {
            return "https://player.vimeo.com/video/{$vimeoId}";
        }

        return null;
    }

    public static function extractYoutubeId(?string $rawUrl): ?string
    {
        $parsed = self::parseWhitelistedUrl($rawUrl, self::YOUTUBE_HOSTS);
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

    public static function extractVimeoId(?string $rawUrl): ?string
    {
        $parsed = self::parseWhitelistedUrl($rawUrl, self::VIMEO_HOSTS);
        if ($parsed === null) {
            return null;
        }

        $path = trim($parsed['path'], '/');

        if (preg_match('#^(?:video/)?(\d{4,15})(?:/.*)?$#', $path, $matches) !== 1) {
            return null;
        }

        return $matches[1];
    }

    /**
     * @param  list<string>  $allowedHosts
     * @return array{host: string, path: string, query: string}|null
     */
    private static function parseWhitelistedUrl(?string $rawUrl, array $allowedHosts): ?array
    {
        if (! is_string($rawUrl)) {
            return null;
        }

        $url = trim($rawUrl);
        if ($url === '' || filter_var($url, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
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
