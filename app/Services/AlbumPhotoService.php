<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Album;
use App\Models\Photo;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Throwable;

class AlbumPhotoService
{
    public function __construct(
        private readonly ImageService $imageService
    ) {}

    /**
     * Proses dan simpan satu atau banyak foto ke album secara atomik.
     * Jika pemrosesan gambar atau transaksi DB gagal, seluruh file WebP
     * yang sempat ditulis otomatis dihapus agar tidak menyisakan orphan file.
     *
     * @param  list<UploadedFile>  $files
     * @return Collection<int, Photo>
     */
    public function uploadPhotos(Album $album, array $files): Collection
    {
        if ($files === []) {
            return collect();
        }

        // Validasi seluruh berkas terlebih dahulu sebelum menghabiskan CPU/disk untuk encoding.
        foreach ($files as $file) {
            $this->imageService->validateUploadedImage($file);
        }

        $directory = "albums/{$album->id}";
        $processedItems = [];
        $writtenPaths = [];

        try {
            foreach ($files as $file) {
                $paths = $this->imageService->processAlbumPhoto($file, $directory);
                $processedItems[] = $paths;
                $writtenPaths[] = $paths['thumb_path'];
                $writtenPaths[] = $paths['large_path'];
            }

            /** @var Collection<int, Photo> $createdPhotos */
            $createdPhotos = DB::transaction(function () use ($album, $processedItems): Collection {
                /** @var Album $lockedAlbum */
                $lockedAlbum = Album::query()
                    ->whereKey($album->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                $nextSortOrder = ((int) $lockedAlbum->photos()->max('sort_order')) + 1;
                $created = collect();

                foreach ($processedItems as $paths) {
                    $photo = $lockedAlbum->photos()->create([
                        'thumb_path' => $paths['thumb_path'],
                        'large_path' => $paths['large_path'],
                        'caption' => null,
                        'alt_text' => null,
                        'sort_order' => $nextSortOrder,
                    ]);

                    $photo->setRelation('album', $lockedAlbum);
                    $created->push($photo);
                    $nextSortOrder++;
                }

                // Auto-cover: foto pertama otomatis menjadi sampul jika album belum punya sampul.
                if (trim((string) $lockedAlbum->cover_photo_path) === '' && $created->isNotEmpty()) {
                    /** @var Photo $firstPhoto */
                    $firstPhoto = $created->first();
                    $lockedAlbum->cover_photo_path = $firstPhoto->thumb_path;
                    $lockedAlbum->save();
                }

                return $created;
            });

            $album->refresh();

            return $createdPhotos;
        } catch (Throwable $e) {
            // Design for failure: pastikan 0 orphan file tertinggal di storage saat error terjadi.
            $this->imageService->deleteFiles($writtenPaths);

            throw $e;
        }
    }

    /**
     * Perbarui metadata foto (caption, alt_text, dan opsional sort_order).
     *
     * @param  array{caption?: ?string, alt_text?: ?string, sort_order?: int}  $attributes
     */
    public function updatePhoto(Photo $photo, array $attributes): Photo
    {
        $payload = [
            'caption' => isset($attributes['caption']) && trim((string) $attributes['caption']) !== ''
                ? trim((string) $attributes['caption'])
                : null,
            'alt_text' => isset($attributes['alt_text']) && trim((string) $attributes['alt_text']) !== ''
                ? trim((string) $attributes['alt_text'])
                : null,
        ];

        if (array_key_exists('sort_order', $attributes)) {
            $payload['sort_order'] = (int) $attributes['sort_order'];
        }

        $photo->fill($payload);
        $photo->save();

        return $photo->refresh();
    }

    /**
     * Tetapkan foto tertentu dalam album sebagai sampul album aktif.
     */
    public function setAlbumCover(Album $album, Photo $photo): Album
    {
        if ($photo->album_id !== $album->id) {
            throw (new ModelNotFoundException)->setModel(Photo::class, [$photo->id]);
        }

        $staleStandaloneCover = null;

        DB::transaction(function () use ($album, $photo, &$staleStandaloneCover): void {
            /** @var Album $lockedAlbum */
            $lockedAlbum = Album::query()
                ->whereKey($album->id)
                ->lockForUpdate()
                ->firstOrFail();

            $previousCover = trim((string) $lockedAlbum->cover_photo_path);

            $lockedAlbum->cover_photo_path = $photo->thumb_path;
            $lockedAlbum->save();

            // Jika sampul lama adalah file mandiri (tidak direferensikan oleh foto mana pun), jadwalkan hapus setelah commit.
            if ($previousCover !== '' && $previousCover !== $photo->thumb_path) {
                $stillReferenced = Photo::query()
                    ->where('album_id', $lockedAlbum->id)
                    ->where(function ($query) use ($previousCover): void {
                        $query->where('thumb_path', $previousCover)
                            ->orWhere('large_path', $previousCover);
                    })
                    ->exists();

                if (! $stillReferenced) {
                    $staleStandaloneCover = $previousCover;
                }
            }
        });

        if ($staleStandaloneCover !== null) {
            $this->imageService->deleteFiles($staleStandaloneCover);
        }

        return $album->refresh();
    }

    /**
     * Simpan urutan baru foto dalam sebuah album secara atomik.
     *
     * @param  list<int>  $orderedPhotoIds
     * @return EloquentCollection<int, Photo>
     */
    public function reorderPhotos(Album $album, array $orderedPhotoIds): EloquentCollection
    {
        DB::transaction(function () use ($album, $orderedPhotoIds): void {
            /** @var Album $lockedAlbum */
            $lockedAlbum = Album::query()
                ->whereKey($album->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var list<int> $existingIds */
            $existingIds = $lockedAlbum->photos()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
            $existingLookup = array_flip($existingIds);

            $finalOrder = [];
            foreach ($orderedPhotoIds as $rawId) {
                $id = (int) $rawId;
                if (isset($existingLookup[$id]) && ! in_array($id, $finalOrder, true)) {
                    $finalOrder[] = $id;
                }
            }

            foreach ($existingIds as $remainingId) {
                if (! in_array($remainingId, $finalOrder, true)) {
                    $finalOrder[] = $remainingId;
                }
            }

            if ($finalOrder !== []) {
                $casesSql = [];
                $bindings = [];

                foreach ($finalOrder as $index => $photoId) {
                    $casesSql[] = 'WHEN ? THEN ?';
                    $bindings[] = $photoId;
                    $bindings[] = $index + 1;
                }

                $placeholders = implode(', ', array_fill(0, count($finalOrder), '?'));
                $bindings[] = $lockedAlbum->id;
                foreach ($finalOrder as $photoId) {
                    $bindings[] = $photoId;
                }

                DB::update(
                    sprintf(
                        'UPDATE photos SET sort_order = CASE id %s END WHERE album_id = ? AND id IN (%s)',
                        implode(' ', $casesSql),
                        $placeholders
                    ),
                    $bindings
                );
            }
        });

        PublicCacheService::bump(PublicCacheService::DOMAIN_GALLERY);

        return $album->photos()->get();
    }

    /**
     * Hapus satu foto beserta file WebP fisiknya setelah DB commit,
     * serta perbarui sampul album otomatis bila foto sampul ikut terhapus.
     *
     * @return array{
     *     deleted_id: int,
     *     album_id: int,
     *     album_cover_path: ?string,
     *     album_cover_url: ?string,
     *     remaining_count: int
     * }
     */
    public function deletePhoto(Photo $photo): array
    {
        $albumId = (int) $photo->album_id;
        $photoId = (int) $photo->id;
        $filesToDelete = [];

        /** @var array{album_cover_path: ?string, album_cover_url: ?string, remaining_count: int} $result */
        $result = DB::transaction(function () use ($albumId, $photoId, &$filesToDelete): array {
            /** @var Album $lockedAlbum */
            $lockedAlbum = Album::query()
                ->whereKey($albumId)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Photo $target */
            $target = Photo::query()
                ->where('album_id', $lockedAlbum->id)
                ->whereKey($photoId)
                ->firstOrFail();

            $filesToDelete = [$target->thumb_path, $target->large_path];
            $wasCover = in_array($lockedAlbum->cover_photo_path, [$target->thumb_path, $target->large_path], true);

            $target->delete();

            if ($wasCover) {
                /** @var Photo|null $fallbackCover */
                $fallbackCover = $lockedAlbum->photos()->first();
                $lockedAlbum->cover_photo_path = $fallbackCover?->thumb_path;
                $lockedAlbum->save();
            }

            $remainingCount = $lockedAlbum->photos()->count();

            return [
                'album_cover_path' => $lockedAlbum->cover_photo_path,
                'album_cover_url' => $lockedAlbum->cover_url,
                'remaining_count' => $remainingCount,
            ];
        });

        // Hapus file fisik setelah transaksi DB benar-benar commit untuk mencegah broken image saat rollback.
        $this->imageService->deleteFiles($filesToDelete);

        return [
            'deleted_id' => $photoId,
            'album_id' => $albumId,
            'album_cover_path' => $result['album_cover_path'],
            'album_cover_url' => $result['album_cover_url'],
            'remaining_count' => $result['remaining_count'],
        ];
    }

    /**
     * Hapus massal foto terpilih milik suatu album secara atomik + hapus seluruh file WebP fisiknya.
     *
     * @param  list<int>  $photoIds
     * @return array{
     *     deleted_ids: list<int>,
     *     deleted_count: int,
     *     album_cover_path: ?string,
     *     album_cover_url: ?string,
     *     remaining_count: int
     * }
     */
    public function bulkDeletePhotos(Album $album, array $photoIds): array
    {
        $normalizedIds = array_values(array_unique(array_map(static fn (mixed $id): int => (int) $id, $photoIds)));
        $filesToDelete = [];

        /** @var array{deleted_ids: list<int>, album_cover_path: ?string, album_cover_url: ?string, remaining_count: int} $result */
        $result = DB::transaction(function () use ($album, $normalizedIds, &$filesToDelete): array {
            /** @var Album $lockedAlbum */
            $lockedAlbum = Album::query()
                ->whereKey($album->id)
                ->lockForUpdate()
                ->firstOrFail();

            $targets = Photo::query()
                ->where('album_id', $lockedAlbum->id)
                ->whereIn('id', $normalizedIds)
                ->get(['id', 'thumb_path', 'large_path']);

            if ($targets->isEmpty()) {
                return [
                    'deleted_ids' => [],
                    'album_cover_path' => $lockedAlbum->cover_photo_path,
                    'album_cover_url' => $lockedAlbum->cover_url,
                    'remaining_count' => $lockedAlbum->photos()->count(),
                ];
            }

            $deletedIds = [];
            foreach ($targets as $target) {
                $deletedIds[] = (int) $target->id;
                $filesToDelete[] = $target->thumb_path;
                $filesToDelete[] = $target->large_path;
            }

            $coverDeleted = $lockedAlbum->cover_photo_path !== null
                && in_array($lockedAlbum->cover_photo_path, $filesToDelete, true);

            Photo::query()
                ->where('album_id', $lockedAlbum->id)
                ->whereIn('id', $deletedIds)
                ->delete();

            if ($coverDeleted) {
                /** @var Photo|null $fallbackCover */
                $fallbackCover = $lockedAlbum->photos()->first();
                $lockedAlbum->cover_photo_path = $fallbackCover?->thumb_path;
                $lockedAlbum->save();
            }

            return [
                'deleted_ids' => $deletedIds,
                'album_cover_path' => $lockedAlbum->cover_photo_path,
                'album_cover_url' => $lockedAlbum->cover_url,
                'remaining_count' => $lockedAlbum->photos()->count(),
            ];
        });

        $this->imageService->deleteFiles($filesToDelete);
        if ($result['deleted_ids'] !== []) {
            PublicLandingService::clearStatsCache();
            PublicCacheService::bump(PublicCacheService::DOMAIN_LANDING, PublicCacheService::DOMAIN_GALLERY);
            AdminDashboardService::clearCache();
        }
        $album->refresh();

        return [
            'deleted_ids' => $result['deleted_ids'],
            'deleted_count' => count($result['deleted_ids']),
            'album_cover_path' => $result['album_cover_path'],
            'album_cover_url' => $result['album_cover_url'],
            'remaining_count' => $result['remaining_count'],
        ];
    }

    /**
     * Hapus album beserta seluruh record foto dan seluruh file WebP fisiknya
     * (thumb_path, large_path, serta cover_photo_path mandiri).
     */
    public function deleteAlbum(Album $album): void
    {
        $albumId = (int) $album->id;
        $filesToDelete = [];

        DB::transaction(function () use ($albumId, &$filesToDelete): void {
            /** @var Album $lockedAlbum */
            $lockedAlbum = Album::query()
                ->whereKey($albumId)
                ->lockForUpdate()
                ->firstOrFail();

            $photos = $lockedAlbum->photos()->get(['thumb_path', 'large_path']);

            foreach ($photos as $photo) {
                $filesToDelete[] = $photo->thumb_path;
                $filesToDelete[] = $photo->large_path;
            }

            if (is_string($lockedAlbum->cover_photo_path) && trim($lockedAlbum->cover_photo_path) !== '') {
                $filesToDelete[] = $lockedAlbum->cover_photo_path;
            }

            // FK photos.album_id memakai cascadeOnDelete sehingga seluruh baris foto ikut terhapus atomik.
            $lockedAlbum->delete();
        });

        $this->imageService->deleteFiles($filesToDelete);
        $this->imageService->deleteDirectoryIfEmpty("albums/{$albumId}");
    }

    /**
     * Format data foto konsisten untuk state Alpine.js dan respons JSON endpoint foto.
     *
     * @return array<string, mixed>
     */
    public function serializePhoto(Photo $photo, ?string $albumCoverPath): array
    {
        $isCover = is_string($albumCoverPath)
            && trim($albumCoverPath) !== ''
            && in_array($albumCoverPath, [$photo->thumb_path, $photo->large_path], true);

        return [
            'id' => (int) $photo->id,
            'album_id' => (int) $photo->album_id,
            'thumb_path' => $photo->thumb_path,
            'large_path' => $photo->large_path,
            'thumb_url' => $photo->thumb_url,
            'large_url' => $photo->large_url,
            'caption' => $photo->caption ?? '',
            'alt_text' => $photo->alt_text ?? '',
            'effective_alt_text' => $photo->effective_alt_text,
            'sort_order' => (int) $photo->sort_order,
            'is_cover' => $isCover,
            'update_url' => route('admin.photos.update', ['photo' => $photo->id]),
            'delete_url' => route('admin.photos.destroy', ['photo' => $photo->id]),
            'set_cover_url' => route('admin.albums.cover.update', [
                'album' => $photo->album_id,
                'photo' => $photo->id,
            ]),
        ];
    }
}
