<?php

declare(strict_types=1);

namespace App\Services;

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

                return Video::query()->create([
                    'title' => $attributes['title'],
                    'slug' => $attributes['slug'],
                    'category_label' => $attributes['category_label'] ?? null,
                    'embed_url' => $normalizedEmbedUrl,
                    'video_path' => $videoPath,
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
