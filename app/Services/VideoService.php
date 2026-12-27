<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Category;
use App\Models\Video;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class VideoService
{
    private const MEDIA_DIRECTORY = 'videos';

    private const VIDEO_FILE_DIRECTORY = 'videos/media';

    private const THUMBNAIL_MAX_WIDTH = 1280;

    private const THUMBNAIL_MAX_HEIGHT = 1600;

    private const THUMBNAIL_QUALITY = 82;

    public function __construct(
        private readonly ImageService $imageService,
        private readonly VideoEmbedService $videoEmbedService
    ) {}

    /**
     * Buat entri video baru dengan URL embed ternormalisasi dan/atau file video lokal MP4/WebM,
     * konversi thumbnail opsional ke WebP, serta penegakan aturan tunggal `is_featured = true`.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(
        array $attributes,
        ?UploadedFile $thumbnail = null,
        ?UploadedFile $videoFile = null
    ): Video {
        $rawEmbedUrl = is_string($attributes['embed_url'] ?? null) ? trim($attributes['embed_url']) : '';
        $normalizedEmbedUrl = null;

        if ($rawEmbedUrl !== '') {
            $normalizedEmbedUrl = $this->videoEmbedService->normalize($rawEmbedUrl);
            if ($normalizedEmbedUrl === null) {
                throw new InvalidArgumentException('URL embed video tidak valid atau berasal dari domain di luar whitelist.');
            }
        }

        if ($normalizedEmbedUrl === null && $videoFile === null) {
            throw new InvalidArgumentException('Video wajib memiliki URL embed whitelist atau file video lokal MP4/WebM.');
        }

        $thumbnailPath = null;
        $videoPath = null;

        try {
            if ($thumbnail !== null) {
                $thumbnailPath = $this->imageService->processCoverOrThumbnail(
                    file: $thumbnail,
                    directory: self::MEDIA_DIRECTORY,
                    maxWidth: self::THUMBNAIL_MAX_WIDTH,
                    quality: self::THUMBNAIL_QUALITY,
                    maxHeight: self::THUMBNAIL_MAX_HEIGHT,
                );
            }

            if ($videoFile !== null) {
                $videoPath = $this->storeVideoFile($videoFile);
            }

            $isFeatured = (bool) ($attributes['is_featured'] ?? false);

            return DB::transaction(function () use ($attributes, $normalizedEmbedUrl, $videoPath, $thumbnailPath, $isFeatured): Video {
                if ($isFeatured) {
                    $this->clearOtherFeaturedVideos();
                }

                $resolvedCategory = $this->resolveAndSyncCategory(
                    categoryId: isset($attributes['category_id']) ? (int) $attributes['category_id'] : null,
                    categoryLabel: is_string($attributes['category_label'] ?? null) ? $attributes['category_label'] : null,
                );

                return Video::query()->create([
                    'title' => $attributes['title'],
                    'slug' => $attributes['slug'],
                    'category_id' => $resolvedCategory['category_id'],
                    'category_label' => $resolvedCategory['category_label'],
                    'embed_url' => $normalizedEmbedUrl,
                    'video_path' => $videoPath,
                    'thumbnail_path' => $thumbnailPath,
                    'video_date' => $attributes['video_date'] ?? now()->format('Y-m-d'),
                    'synopsis' => $attributes['synopsis'] ?? null,
                    'is_featured' => $isFeatured,
                    'status' => $attributes['status'],
                    'is_cleared_for_public' => (bool) ($attributes['is_cleared_for_public'] ?? false),
                    'sort_order' => (int) ($attributes['sort_order'] ?? 0),
                ]);
            });
        } catch (Throwable $e) {
            $this->imageService->deleteFiles([$thumbnailPath, $videoPath]);

            throw $e;
        }
    }

    /**
     * Perbarui metadata video, normalisasi URL embed, kelola penggantian/penghapusan file video lokal
     * dan thumbnail kustom, serta jaga invarian `is_featured = true` tunggal secara atomik.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(
        Video $video,
        array $attributes,
        ?UploadedFile $thumbnail = null,
        bool $removeThumbnail = false,
        ?UploadedFile $videoFile = null,
        bool $removeVideoFile = false
    ): Video {
        $rawEmbedUrl = is_string($attributes['embed_url'] ?? null) ? trim($attributes['embed_url']) : '';
        $normalizedEmbedUrl = null;

        if ($rawEmbedUrl !== '') {
            $normalizedEmbedUrl = $this->videoEmbedService->normalize($rawEmbedUrl);
            if ($normalizedEmbedUrl === null) {
                throw new InvalidArgumentException('URL embed video tidak valid atau berasal dari domain di luar whitelist.');
            }
        }

        $newThumbnailPath = null;
        $staleThumbnailPath = null;
        $newVideoPath = null;
        $staleVideoPath = null;

        $isFeatured = (bool) ($attributes['is_featured'] ?? false);

        try {
            if ($thumbnail !== null) {
                $newThumbnailPath = $this->imageService->processCoverOrThumbnail(
                    file: $thumbnail,
                    directory: self::MEDIA_DIRECTORY,
                    maxWidth: self::THUMBNAIL_MAX_WIDTH,
                    quality: self::THUMBNAIL_QUALITY,
                    maxHeight: self::THUMBNAIL_MAX_HEIGHT,
                );
            }

            if ($videoFile !== null) {
                $newVideoPath = $this->storeVideoFile($videoFile);
            }

            $updated = DB::transaction(function () use (
                $video,
                $attributes,
                $normalizedEmbedUrl,
                $newThumbnailPath,
                $removeThumbnail,
                $newVideoPath,
                $removeVideoFile,
                $isFeatured,
                &$staleThumbnailPath,
                &$staleVideoPath
            ): Video {
                /** @var Video $locked */
                $locked = Video::query()
                    ->whereKey($video->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $retainsVideoPath = is_string($locked->video_path)
                    && trim($locked->video_path) !== ''
                    && ! $removeVideoFile;

                if ($normalizedEmbedUrl === null && $newVideoPath === null && ! $retainsVideoPath) {
                    throw new InvalidArgumentException('Video wajib memiliki URL embed whitelist atau file video lokal MP4/WebM.');
                }

                if ($isFeatured) {
                    $this->clearOtherFeaturedVideos((int) $locked->id);
                }

                $resolvedCategory = $this->resolveAndSyncCategory(
                    categoryId: isset($attributes['category_id']) ? (int) $attributes['category_id'] : null,
                    categoryLabel: is_string($attributes['category_label'] ?? null) ? $attributes['category_label'] : null,
                    existingVideo: $locked,
                    renameGlobally: (bool) ($attributes['rename_category_globally'] ?? false),
                );

                $resolvedDate = $attributes['video_date']
                    ?? $locked->video_date?->format('Y-m-d')
                    ?? $locked->created_at?->format('Y-m-d')
                    ?? now()->format('Y-m-d');

                $payload = [
                    'title' => $attributes['title'],
                    'slug' => $attributes['slug'],
                    'category_id' => $resolvedCategory['category_id'],
                    'category_label' => $resolvedCategory['category_label'],
                    'embed_url' => $normalizedEmbedUrl,
                    'video_date' => $resolvedDate,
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

                if ($newVideoPath !== null) {
                    if (is_string($locked->video_path) && $locked->video_path !== $newVideoPath) {
                        $staleVideoPath = $locked->video_path;
                    }
                    $payload['video_path'] = $newVideoPath;
                } elseif ($removeVideoFile && is_string($locked->video_path) && trim($locked->video_path) !== '') {
                    $staleVideoPath = $locked->video_path;
                    $payload['video_path'] = null;
                }

                $locked->update($payload);

                return $locked->refresh();
            });
        } catch (Throwable $e) {
            $this->imageService->deleteFiles([$newThumbnailPath, $newVideoPath]);

            throw $e;
        }

        $this->imageService->deleteFiles([$staleThumbnailPath, $staleVideoPath]);

        return $updated;
    }

    /**
     * Hapus record video beserta file thumbnail kustom WebP dan file video lokal fisiknya pasca-commit.
     */
    public function delete(Video $video): void
    {
        $thumbnailPath = null;
        $videoPath = null;

        DB::transaction(function () use ($video, &$thumbnailPath, &$videoPath): void {
            /** @var Video $locked */
            $locked = Video::query()
                ->whereKey($video->id)
                ->lockForUpdate()
                ->firstOrFail();

            $thumbnailPath = $locked->thumbnail_path;
            $videoPath = $locked->video_path;
            $locked->delete();
        });

        $this->imageService->deleteFiles([$thumbnailPath, $videoPath]);
    }

    /**
     * Sinkronkan kategori video dengan master `categories` ("Kategori Kegiatan"):
     * - Menautkan nama kategori ke record `Category` (membuat baru bila input manual belum ada)
     * - Bila `renameGlobally = true`, mengubah nama kategori lama sehingga seluruh video & kategori terkait terupdate.
     *
     * @return array{category_id: ?int, category_label: ?string}
     */
    private function resolveAndSyncCategory(
        ?int $categoryId,
        ?string $categoryLabel,
        ?Video $existingVideo = null,
        bool $renameGlobally = false
    ): array {
        $trimmedLabel = is_string($categoryLabel) ? trim($categoryLabel) : '';

        if ($trimmedLabel === '' && $categoryId !== null) {
            $category = Category::query()->find($categoryId);
            if ($category !== null) {
                return [
                    'category_id' => (int) $category->id,
                    'category_label' => $category->name,
                ];
            }
        }

        if ($trimmedLabel === '') {
            return [
                'category_id' => null,
                'category_label' => null,
            ];
        }

        $oldLabel = $existingVideo !== null ? trim((string) ($existingVideo->category_label ?? '')) : '';
        $oldCategoryId = $existingVideo?->category_id;

        if (
            $renameGlobally
            && $existingVideo !== null
            && $oldLabel !== ''
            && mb_strtolower($oldLabel) !== mb_strtolower($trimmedLabel)
        ) {
            return $this->renameCategoryAcrossVideos($oldCategoryId, $oldLabel, $trimmedLabel);
        }

        $category = $this->findOrCreateCategoryByName($trimmedLabel);

        return [
            'category_id' => (int) $category->id,
            'category_label' => $category->name,
        ];
    }

    /**
     * @return array{category_id: int, category_label: string}
     */
    private function renameCategoryAcrossVideos(?int $oldCategoryId, string $oldLabel, string $newLabel): array
    {
        $existingTarget = Category::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($newLabel)])
            ->first();

        $oldCategory = $oldCategoryId !== null
            ? Category::query()->find($oldCategoryId)
            : Category::query()->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($oldLabel)])->first();

        if ($existingTarget !== null) {
            $targetCategory = $existingTarget;
        } elseif ($oldCategory !== null) {
            $oldCategory->update(['name' => $newLabel]);
            $targetCategory = $oldCategory->refresh();
        } else {
            $targetCategory = $this->findOrCreateCategoryByName($newLabel);
        }

        DB::table('videos')
            ->where(function ($query) use ($oldCategoryId, $oldLabel): void {
                if ($oldCategoryId !== null) {
                    $query->where('category_id', $oldCategoryId);
                }
                $query->orWhereRaw('LOWER(TRIM(category_label)) = ?', [mb_strtolower($oldLabel)]);
            })
            ->update([
                'category_id' => $targetCategory->id,
                'category_label' => $targetCategory->name,
                'updated_at' => now(),
            ]);

        Video::clearCategoryLabelsCache();
        PublicCacheService::bump(
            PublicCacheService::DOMAIN_LANDING,
            PublicCacheService::DOMAIN_GALLERY,
            PublicCacheService::DOMAIN_VIDEO
        );

        return [
            'category_id' => (int) $targetCategory->id,
            'category_label' => $targetCategory->name,
        ];
    }

    private function findOrCreateCategoryByName(string $name): Category
    {
        $existing = Category::query()
            ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
            ->first();

        if ($existing !== null) {
            return $existing;
        }

        $baseSlug = Str::slug($name);
        if ($baseSlug === '') {
            $baseSlug = 'kategori';
        }
        $baseSlug = Str::substr($baseSlug, 0, 180);

        $slug = $baseSlug;
        $counter = 2;
        while (Category::query()->where('slug', $slug)->exists()) {
            $suffix = '-'.$counter;
            $slug = Str::substr($baseSlug, 0, 191 - strlen($suffix)).$suffix;
            $counter++;
        }

        $nextSortOrder = ((int) Category::query()->max('sort_order')) + 1;

        return Category::query()->create([
            'name' => Str::substr($name, 0, 120),
            'slug' => $slug,
            'sort_order' => min(9999, $nextSortOrder),
        ]);
    }

    /**
     * Simpan file video lokal MP4/WebM tervalidasi dengan nama UUID aman pada disk media publik.
     */
    private function storeVideoFile(UploadedFile $videoFile): string
    {
        $disk = (string) config('media.disk', 'public');
        $ext = strtolower($videoFile->guessExtension() ?: $videoFile->getClientOriginalExtension() ?: 'mp4');
        if (! in_array($ext, ['mp4', 'webm'], true)) {
            $ext = 'mp4';
        }

        $filename = (string) Str::uuid().'.'.$ext;
        $storedPath = Storage::disk($disk)->putFileAs(self::VIDEO_FILE_DIRECTORY, $videoFile, $filename);

        if (! is_string($storedPath) || $storedPath === '') {
            throw new RuntimeException('Gagal menyimpan file video lokal ke penyimpanan media.');
        }

        return $storedPath;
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
