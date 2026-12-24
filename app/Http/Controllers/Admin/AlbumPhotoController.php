<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkDeletePhotosRequest;
use App\Http\Requests\Admin\ReorderPhotosRequest;
use App\Http\Requests\Admin\UpdatePhotoRequest;
use App\Http\Requests\Admin\UploadPhotosRequest;
use App\Models\Album;
use App\Models\Photo;
use App\Services\AlbumPhotoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Throwable;

class AlbumPhotoController extends Controller
{
    public function __construct(
        private readonly AlbumPhotoService $albumPhotoService
    ) {}

    public function store(UploadPhotosRequest $request, Album $album): JsonResponse|RedirectResponse
    {
        /** @var list<UploadedFile> $files */
        $files = array_values(array_filter(
            (array) $request->file('photos', []),
            static fn (mixed $file): bool => $file instanceof UploadedFile
        ));

        try {
            $createdPhotos = $this->albumPhotoService->uploadPhotos($album, $files);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => [
                        'photos' => [$e->getMessage()],
                    ],
                ], 422);
            }

            return redirect()
                ->route('admin.albums.edit', $album)
                ->withErrors(['photos' => $e->getMessage()]);
        } catch (Throwable $e) {
            report($e);

            $errorMessage = 'Gagal memproses foto unggahan menjadi WebP. Tidak ada file yang disimpan ke storage.';

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $errorMessage,
                ], 500);
            }

            return redirect()
                ->route('admin.albums.edit', $album)
                ->with('error', $errorMessage);
        }

        $count = $createdPhotos->count();
        $message = $count === 1
            ? '1 foto berhasil diunggah dan dikonversi ke WebP bebas EXIF.'
            : "{$count} foto berhasil diunggah dan dikonversi ke WebP bebas EXIF.";

        if ($request->expectsJson()) {
            $serialized = $createdPhotos
                ->map(fn (Photo $photo): array => $this->albumPhotoService->serializePhoto($photo, $album->cover_photo_path))
                ->values()
                ->all();

            return response()->json([
                'message' => $message,
                'photos' => $serialized,
                'album_cover_path' => $album->cover_photo_path,
                'album_cover_url' => $album->cover_url,
                'total_photos' => $album->photos()->count(),
            ], 201);
        }

        return redirect()
            ->route('admin.albums.edit', $album)
            ->with('success', $message);
    }

    public function update(UpdatePhotoRequest $request, Photo $photo): JsonResponse|RedirectResponse
    {
        $updated = $this->albumPhotoService->updatePhoto($photo, $request->validated());
        $updated->load('album:id,cover_photo_path');

        $message = 'Keterangan dan teks alternatif foto berhasil diperbarui.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'photo' => $this->albumPhotoService->serializePhoto($updated, $updated->album?->cover_photo_path),
            ]);
        }

        return redirect()
            ->route('admin.albums.edit', ['album' => $updated->album_id])
            ->with('success', $message);
    }

    public function setCover(Request $request, Album $album, Photo $photo): JsonResponse|RedirectResponse
    {
        $updatedAlbum = $this->albumPhotoService->setAlbumCover($album, $photo);
        $message = 'Foto sampul album berhasil diperbarui.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'cover_photo_id' => (int) $photo->id,
                'album_cover_path' => $updatedAlbum->cover_photo_path,
                'album_cover_url' => $updatedAlbum->cover_url,
            ]);
        }

        return redirect()
            ->route('admin.albums.edit', $updatedAlbum)
            ->with('success', $message);
    }

    public function reorder(ReorderPhotosRequest $request, Album $album): JsonResponse|RedirectResponse
    {
        /** @var list<int> $photoIds */
        $photoIds = array_map(
            static fn (mixed $id): int => (int) $id,
            (array) $request->validated('photo_ids')
        );

        $orderedPhotos = $this->albumPhotoService->reorderPhotos($album, $photoIds);
        $message = 'Urutan foto dalam album berhasil diperbarui.';

        if ($request->expectsJson()) {
            $serialized = $orderedPhotos
                ->map(function (Photo $photo) use ($album): array {
                    $photo->setRelation('album', $album);

                    return $this->albumPhotoService->serializePhoto($photo, $album->cover_photo_path);
                })
                ->values()
                ->all();

            return response()->json([
                'message' => $message,
                'photos' => $serialized,
            ]);
        }

        return redirect()
            ->route('admin.albums.edit', $album)
            ->with('success', $message);
    }

    public function destroy(Request $request, Photo $photo): JsonResponse|RedirectResponse
    {
        $result = $this->albumPhotoService->deletePhoto($photo);
        $message = 'Foto beserta file WebP fisiknya berhasil dihapus.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                ...$result,
            ]);
        }

        return redirect()
            ->route('admin.albums.edit', ['album' => $result['album_id']])
            ->with('success', $message);
    }

    public function bulkDestroy(BulkDeletePhotosRequest $request, Album $album): JsonResponse|RedirectResponse
    {
        /** @var list<int> $photoIds */
        $photoIds = array_map(
            static fn (mixed $id): int => (int) $id,
            (array) $request->validated('photo_ids')
        );

        $result = $this->albumPhotoService->bulkDeletePhotos($album, $photoIds);
        $deletedCount = $result['deleted_count'];
        $message = $deletedCount > 0
            ? "{$deletedCount} foto terpilih beserta file WebP fisiknya berhasil dihapus."
            : 'Tidak ada foto yang dihapus.';

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                ...$result,
            ]);
        }

        return redirect()
            ->route('admin.albums.edit', $album)
            ->with($deletedCount > 0 ? 'success' : 'info', $message);
    }
}
