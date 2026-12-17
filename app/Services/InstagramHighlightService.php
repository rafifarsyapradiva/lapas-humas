<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\InstagramHighlight;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

class InstagramHighlightService
{
    private const MEDIA_DIRECTORY = 'instagram';

    public function __construct(
        private readonly ImageService $imageService
    ) {}

    /**
     * Buat highlight Instagram baru dengan konversi thumbnail lokal ke WebP bebas EXIF.
     * Jika penyimpanan DB gagal, file WebP baru langsung dibersihkan (0 orphan file).
     *
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, UploadedFile $thumbnail): InstagramHighlight
    {
        $thumbnailPath = $this->imageService->processCoverOrThumbnail(
            file: $thumbnail,
            directory: self::MEDIA_DIRECTORY,
            maxWidth: (int) config('media.sizes.thumb.max_width', 720),
            quality: (int) config('media.sizes.thumb.quality', 80),
        );

        try {
            return DB::transaction(function () use ($attributes, $thumbnailPath): InstagramHighlight {
                return InstagramHighlight::query()->create([
                    'post_url' => $attributes['post_url'],
                    'post_type' => $attributes['post_type'],
                    'caption' => $attributes['caption'] ?? null,
                    'thumbnail_path' => $thumbnailPath,
                    'posted_at' => $attributes['posted_at'] ?? null,
                    'sort_order' => (int) ($attributes['sort_order'] ?? 0),
                    'status' => $attributes['status'],
                    'is_cleared_for_public' => (bool) ($attributes['is_cleared_for_public'] ?? false),
                ]);
            });
        } catch (Throwable $e) {
            $this->imageService->deleteFiles($thumbnailPath);

            throw $e;
        }
    }

    /**
     * Perbarui highlight Instagram dan otomatis hapus thumbnail lama dari storage setelah commit
     * apabila admin mengunggah thumbnail pengganti.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function update(
        InstagramHighlight $highlight,
        array $attributes,
        ?UploadedFile $thumbnail = null
    ): InstagramHighlight {
        $newThumbnailPath = null;
        $staleThumbnailPath = null;

        if ($thumbnail !== null) {
            $newThumbnailPath = $this->imageService->processCoverOrThumbnail(
                file: $thumbnail,
                directory: self::MEDIA_DIRECTORY,
                maxWidth: (int) config('media.sizes.thumb.max_width', 720),
                quality: (int) config('media.sizes.thumb.quality', 80),
            );
        }

        try {
            $updated = DB::transaction(function () use ($highlight, $attributes, $newThumbnailPath, &$staleThumbnailPath): InstagramHighlight {
                /** @var InstagramHighlight $locked */
                $locked = InstagramHighlight::query()
                    ->whereKey($highlight->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $payload = [
                    'post_url' => $attributes['post_url'],
                    'post_type' => $attributes['post_type'],
                    'caption' => $attributes['caption'] ?? null,
                    'posted_at' => $attributes['posted_at'] ?? null,
                    'sort_order' => (int) ($attributes['sort_order'] ?? 0),
                    'status' => $attributes['status'],
                    'is_cleared_for_public' => (bool) ($attributes['is_cleared_for_public'] ?? false),
                ];

                if ($newThumbnailPath !== null) {
                    if (is_string($locked->thumbnail_path) && $locked->thumbnail_path !== $newThumbnailPath) {
                        $staleThumbnailPath = $locked->thumbnail_path;
                    }
                    $payload['thumbnail_path'] = $newThumbnailPath;
                }

                $locked->update($payload);

                return $locked->refresh();
            });
        } catch (Throwable $e) {
            // Rollback storage jika transaksi DB gagal agar thumbnail lama tetap utuh dan 0 orphan file.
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
     * Hapus record highlight Instagram beserta file thumbnail WebP fisiknya setelah DB commit.
     */
    public function delete(InstagramHighlight $highlight): void
    {
        $thumbnailPath = null;

        DB::transaction(function () use ($highlight, &$thumbnailPath): void {
            /** @var InstagramHighlight $locked */
            $locked = InstagramHighlight::query()
                ->whereKey($highlight->id)
                ->lockForUpdate()
                ->firstOrFail();

            $thumbnailPath = $locked->thumbnail_path;
            $locked->delete();
        });

        if (is_string($thumbnailPath) && trim($thumbnailPath) !== '') {
            $this->imageService->deleteFiles($thumbnailPath);
        }
    }
}
