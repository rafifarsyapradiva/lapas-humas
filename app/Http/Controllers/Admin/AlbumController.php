<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
use App\Http\Controllers\Admin\Concerns\ResolvesSortDirection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAlbumRequest;
use App\Http\Requests\Admin\UpdateAlbumRequest;
use App\Models\Album;
use App\Models\Category;
use App\Models\Photo;
use App\Services\AlbumPhotoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AlbumController extends Controller
{
    use ResolvesPerPage;
    use ResolvesSortDirection;

    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [9, 18, 36];

    private const DEFAULT_PER_PAGE = 9;

    public function __construct(
        private readonly AlbumPhotoService $albumPhotoService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $rawCategoryId = $request->query('category_id');
        $categoryId = is_numeric($rawCategoryId) && (int) $rawCategoryId > 0 ? (int) $rawCategoryId : null;
        $status = strtolower(trim((string) $request->query('status', '')));
        $sort = $this->resolveSortDirection($request);
        $perPage = $this->resolvePerPage($request, self::PER_PAGE_OPTIONS, self::DEFAULT_PER_PAGE);

        if (! in_array($status, ['published', 'draft', 'pending_clearance'], true)) {
            $status = '';
        }

        $albums = Album::query()
            ->select([
                'id',
                'category_id',
                'title',
                'slug',
                'event_date',
                'photographer',
                'cover_photo_path',
                'status',
                'is_cleared_for_public',
                'created_at',
            ])
            ->with('category:id,name')
            ->withCount('photos')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.addcslashes($search, '\\%_').'%';

                $query->where(function (Builder $subQuery) use ($pattern): void {
                    $subQuery->where('title', 'like', $pattern)
                        ->orWhere('slug', 'like', $pattern)
                        ->orWhere('photographer', 'like', $pattern)
                        ->orWhere('description', 'like', $pattern);
                });
            })
            ->when($categoryId !== null, static function (Builder $query) use ($categoryId): void {
                $query->where('category_id', $categoryId);
            })
            ->when($status === 'published', static function (Builder $query): void {
                $query->where('status', PublishStatus::Published->value);
            })
            ->when($status === 'draft', static function (Builder $query): void {
                $query->where('status', PublishStatus::Draft->value);
            })
            ->when($status === 'pending_clearance', static function (Builder $query): void {
                $query->where('status', PublishStatus::Published->value)
                    ->where('is_cleared_for_public', false);
            })
            ->orderedByDate($sort)
            ->paginate($perPage)
            ->withQueryString();

        $categories = Category::cachedOptions();

        return view('admin.albums.index', [
            'albums' => $albums,
            'categories' => $categories,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'defaultPerPage' => self::DEFAULT_PER_PAGE,
            'filters' => [
                'search' => $search,
                'category_id' => $categoryId,
                'status' => $status,
                'sort' => $sort,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(): View
    {
        $categories = Category::cachedOptions();

        return view('admin.albums.create', [
            'categories' => $categories,
            'defaultEventDate' => now()->format('Y-m-d'),
        ]);
    }

    public function store(StoreAlbumRequest $request): RedirectResponse
    {
        $album = Album::query()->create($request->validated());

        return redirect()
            ->route('admin.albums.edit', $album)
            ->with(
                'success',
                sprintf(
                    'Album "%s" berhasil dibuat. Silakan unggah foto dokumentasi pada bagian Kelola Foto di bawah ini.',
                    $album->title
                )
            );
    }

    public function edit(Album $album): View
    {
        $album->load([
            'category:id,name',
            'photos:id,album_id,thumb_path,large_path,caption,alt_text,sort_order',
        ]);
        $categories = Category::cachedOptions();

        $initialPhotos = $album->photos
            ->map(function (Photo $photo) use ($album): array {
                $photo->setRelation('album', $album);

                return $this->albumPhotoService->serializePhoto($photo, $album->cover_photo_path);
            })
            ->values()
            ->all();

        return view('admin.albums.edit', [
            'album' => $album,
            'categories' => $categories,
            'initialPhotos' => $initialPhotos,
            'maxUploadKb' => (int) config('media.max_upload_kb', 20480),
        ]);
    }

    public function update(UpdateAlbumRequest $request, Album $album): RedirectResponse
    {
        $album->update($request->validated());

        return redirect()
            ->route('admin.albums.edit', $album)
            ->with('success', sprintf('Perubahan informasi album "%s" berhasil disimpan.', $album->title));
    }

    public function destroy(Album $album): RedirectResponse
    {
        $title = $album->title;
        $this->albumPhotoService->deleteAlbum($album);

        return redirect()
            ->route('admin.albums.index')
            ->with('success', sprintf('Album "%s" beserta seluruh file foto WebP terkait berhasil dihapus.', $title));
    }
}
