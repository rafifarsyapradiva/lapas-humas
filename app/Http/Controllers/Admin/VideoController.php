<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
use App\Http\Controllers\Admin\Concerns\ResolvesSortDirection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreVideoRequest;
use App\Http\Requests\Admin\UpdateVideoRequest;
use App\Models\Video;
use App\Services\VideoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class VideoController extends Controller
{
    use ResolvesPerPage;
    use ResolvesSortDirection;

    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [9, 18, 36];

    private const DEFAULT_PER_PAGE = 9;

    public function __construct(
        private readonly VideoService $videoService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categoryLabel = trim((string) $request->query('category_label', ''));
        $status = strtolower(trim((string) $request->query('status', '')));
        $sort = $this->resolveSortDirection($request);
        $perPage = $this->resolvePerPage($request, self::PER_PAGE_OPTIONS, self::DEFAULT_PER_PAGE);

        if (! in_array($status, ['published', 'draft', 'pending_clearance'], true)) {
            $status = '';
        }

        $videos = Video::query()
            ->select([
                'id',
                'title',
                'slug',
                'category_id',
                'category_label',
                'embed_url',
                'video_path',
                'thumbnail_path',
                'video_date',
                'is_featured',
                'status',
                'is_cleared_for_public',
                'sort_order',
                'created_at',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.addcslashes($search, '\\%_').'%';

                $query->where(function (Builder $subQuery) use ($pattern): void {
                    $subQuery->where('title', 'like', $pattern)
                        ->orWhere('slug', 'like', $pattern)
                        ->orWhere('category_label', 'like', $pattern)
                        ->orWhere('synopsis', 'like', $pattern);
                });
            })
            ->when($categoryLabel !== '', static function (Builder $query) use ($categoryLabel): void {
                $query->where('category_label', $categoryLabel);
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

        $categoryLabels = Video::allCategoryOptions();

        return view('admin.videos.index', [
            'videos' => $videos,
            'categoryLabels' => $categoryLabels,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'defaultPerPage' => self::DEFAULT_PER_PAGE,
            'filters' => [
                'search' => $search,
                'category_label' => $categoryLabel,
                'status' => $status,
                'sort' => $sort,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(): View
    {
        $nextSortOrder = ((int) Video::query()->max('sort_order')) + 1;
        $currentFeatured = Video::query()->featured()->first(['id', 'title']);

        return view('admin.videos.create', [
            'nextSortOrder' => $nextSortOrder,
            'defaultVideoDate' => now()->format('Y-m-d'),
            'categorySuggestions' => $this->categorySuggestions(),
            'currentFeatured' => $currentFeatured,
            'maxUploadKb' => (int) config('media.max_upload_kb', 20480),
            'maxVideoUploadKb' => (int) config('media.video.max_upload_kb', 30720),
        ]);
    }

    public function store(StoreVideoRequest $request): RedirectResponse
    {
        $thumbnail = $request->file('thumbnail');
        $videoFile = $request->file('video_file');

        $video = $this->videoService->create(
            $request->validated(),
            $thumbnail instanceof UploadedFile ? $thumbnail : null,
            $videoFile instanceof UploadedFile ? $videoFile : null
        );

        return redirect()
            ->route('admin.videos.index')
            ->with('success', sprintf('Video "%s" berhasil ditambahkan.', $video->title));
    }

    public function edit(Video $video): View
    {
        $currentFeatured = Video::query()
            ->featured()
            ->whereKeyNot($video->id)
            ->first(['id', 'title']);

        return view('admin.videos.edit', [
            'video' => $video,
            'categorySuggestions' => $this->categorySuggestions(),
            'currentFeatured' => $currentFeatured,
            'maxUploadKb' => (int) config('media.max_upload_kb', 20480),
            'maxVideoUploadKb' => (int) config('media.video.max_upload_kb', 30720),
        ]);
    }

    public function update(UpdateVideoRequest $request, Video $video): RedirectResponse
    {
        $thumbnail = $request->file('thumbnail');
        $videoFile = $request->file('video_file');

        $updated = $this->videoService->update(
            $video,
            $request->validated(),
            $thumbnail instanceof UploadedFile ? $thumbnail : null,
            $request->boolean('remove_thumbnail'),
            $videoFile instanceof UploadedFile ? $videoFile : null,
            $request->boolean('remove_video_file')
        );

        return redirect()
            ->route('admin.videos.index')
            ->with('success', sprintf('Perubahan video "%s" berhasil disimpan.', $updated->title));
    }

    public function destroy(Video $video): RedirectResponse
    {
        $title = $video->title;
        $this->videoService->delete($video);

        return redirect()
            ->route('admin.videos.index')
            ->with('success', sprintf('Video "%s" beserta file thumbnail kustom terkait berhasil dihapus.', $title));
    }

    /**
     * Gabungkan seluruh kategori sistem ("Kategori Kegiatan") dan kategori video eksisting.
     *
     * @return list<string>
     */
    private function categorySuggestions(): array
    {
        return Video::allCategoryOptions();
    }
}
