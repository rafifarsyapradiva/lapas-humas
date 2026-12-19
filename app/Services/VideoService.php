<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Video;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

class VideoService
{
    private const MEDIA_DIRECTORY = 'videos';

    private const THUMBNAIL_MAX_WIDTH = 1280;

    private const THUMBNAIL_MAX_HEIGHT = 1600;

    private const THUMBNAIL_QUALITY = 82;

    public function __construct(
        private readonly ImageService $imageService,
        private readonly VideoEmbedService $videoEmbedService
    ) {}

    /**
     * Buat entri video baru dengan URL embed ternormalisasi, konversi thumbnail opsional ke WebP,
     * serta penegakan aturan tunggal `is_featured = true` secara atomik dalam DB transaction.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, ?UploadedFile $thumbnail = null): Video
    {
        $normalizedEmbedUrl = $this->videoEmbedService->normalize((string) ($attributes['embed_url'] ?? ''));
        if ($normalizedEmbedUrl === null) {
            throw new InvalidArgumentException('URL embed video tidak valid atau berasal dari domain di luar whitelist.');
        }

        $thumbnailPath = null;
        if ($thumbnail !== null) {
            $thumbnailPath = $this->imageService->processCoverOrThumbnail(
                file: $thumbnail,
                directory: self::MEDIA_DIRECTORY,
                maxWidth: self::THUMBNAIL_MAX_WIDTH,
                quality: self::THUMBNAIL_QUALITY,
                maxHeight: self::THUMBNAIL_MAX_HEIGHT,
            );
        }

        $isFeatured = (bool) ($attributes['is_featured'] ?? false);

        try {
            return DB::transaction(function () use ($attributes, $normalizedEmbedUrl, $thumbnailPath, $isFeatured): Video {
                if ($isFeatured) {
                    $this->clearOtherFeaturedVideos();
                }

                return Video::query()->create([
                    'title' => $attributes['title'],
                    'slug' => $attributes['slug'],
                    'category_label' => $attributes['category_label'] ?? null,
                    'embed_url' => $normalizedEmbedUrl,
                    'thumbnail_path' => $thumbnailPath,
                    'duration' => $attributes['duration'] ?? null,
                    'creator_role' => $attributes['creator_role'] ?? null,
                    'synopsis' => $attributes['synopsis'] ?? null,
                    'is_featured' => $isFeatured,
                    'status' => $attributes['status'],
                    'is_cleared_for_public' => (bool) ($attributes['is_cleared_for_public'] ?? false),
                    'sort_order' => (int) ($attributes['sort_order'] ?? 0),
                ]);
            });
        } catch (Throwable $e) {
            if ($thumbnailPath !== null) {
                $this->imageService->deleteFiles($thumbnailPath);
            }

            throw $e;
        }
    }

    /**
     * Perbarui metadata video, normalisasi URL embed, kelola penggantian/penghapusan thumbnail kustom,
     * serta jaga invarian `is_featured = true` tunggal secara atomik.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(
        Video $video,
        array $attributes,
        ?UploadedFile $thumbnail = null,
        bool $removeThumbnail = false
    ): Video {
        $normalizedEmbedUrl = $this->videoEmbedService->normalize((string) ($attributes['embed_url'] ?? ''));
        if ($normalizedEmbedUrl === null) {
            throw new InvalidArgumentException('URL embed video tidak valid atau berasal dari domain di luar whitelist.');
        }

        $newThumbnailPath = null;
        $staleThumbnailPath = null;

        if ($thumbnail !== null) {
            $newThumbnailPath = $this->imageService->processCoverOrThumbnail(
                file: $thumbnail,
                directory: self::MEDIA_DIRECTORY,
                maxWidth: self::THUMBNAIL_MAX_WIDTH,
                quality: self::THUMBNAIL_QUALITY,
                maxHeight: self::THUMBNAIL_MAX_HEIGHT,
            );
        }

        $isFeatured = (bool) ($attributes['is_featured'] ?? false);

        try {
            $updated = DB::transaction(function () use (
                $video,
                $attributes,
                $normalizedEmbedUrl,
                $newThumbnailPath,
                $removeThumbnail,
                $isFeatured,
                &$staleThumbnailPath
            ): Video {
                /** @var Video $locked */
                $locked = Video::query()
                    ->whereKey($video->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($isFeatured) {
                    $this->clearOtherFeaturedVideos((int) $locked->id);
                }

                $payload = [
                    'title' => $attributes['title'],
                    'slug' => $attributes['slug'],
                    'category_label' => $attributes['category_label'] ?? null,
                    'embed_url' => $normalizedEmbedUrl,
                    'duration' => $attributes['duration'] ?? null,
                    'creator_role' => $attributes['creator_role'] ?? null,
                    'synopsis' => $attributes['synopsis'] ?? null,
                    'is_featured' => $isFeatured,
                    'status' => $attributes['status'],
                    'is_cleared_for_public' => (bool) ($attributes['is_cleared_for_public'] ?? false),
                    'sort_order' => (int) ($attributes['sort_order'] ?? 0),
                ];

                if ($newThumbnailPath !== null) {
                    if (is_string($locked->thumbnail_path) && $locked->thumbnail_path !== $newThumbnailPath) {
                        $staleThumbnailPath = $locked->thumbnail_path;
                    }
                    $payload['thumbnail_path'] = $newThumbnailPath;
                } elseif ($removeThumbnail && is_string($locked->thumbnail_path) && trim($locked->thumbnail_path) !== '') {
                    $staleThumbnailPath = $locked->thumbnail_path;
                    $payload['thumbnail_path'] = null;
                }

                $locked->update($payload);

                return $locked->refresh();
            });
        } catch (Throwable $e) {
            if ($newThumbnailPath !== null) {
                $this->imageService->deleteFiles($newThumbnailPath);
            }

            throw $e;
        }

        if ($staleThumbnailPath !== null) {
            $this->imageService->deleteFiles($staleThumbnailPath);
        }

        return $updated;
    }

    /**
     * Hapus record video beserta file thumbnail kustom WebP fisiknya pasca-commit.
     */
    public function delete(Video $video): void
    {
        $thumbnailPath = null;

        DB::transaction(function () use ($video, &$thumbnailPath): void {
            /** @var Video $locked */
            $locked = Video::query()
                ->whereKey($video->id)
                ->lockForUpdate()
                ->firstOrFail();

            $thumbnailPath = $locked->thumbnail_path;
            $locked->delete();
        });

        if (is_string($thumbnailPath) && trim($thumbnailPath) !== '') {
            $this->imageService->deleteFiles($thumbnailPath);
        }
    }

    /**
     * Pastikan tidak ada video lain yang tetap berstatus unggulan saat video baru ditandai unggulan.
     */
    private function clearOtherFeaturedVideos(?int $exceptId = null): void
    {
        $featuredIds = Video::query()
            ->where('is_featured', true)
            ->when($exceptId !== null, static function ($query) use ($exceptId): void {
                $query->whereKeyNot($exceptId);
            })
            ->lockForUpdate()
            ->pluck('id');

        if ($featuredIds->isNotEmpty()) {
            Video::query()
                ->whereIn('id', $featuredIds->all())
                ->update(['is_featured' => false]);
        }
    }
}
