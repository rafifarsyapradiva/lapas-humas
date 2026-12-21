<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\PublishStatus;
use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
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

    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [9, 18, 36];

    private const DEFAULT_PER_PAGE = 9;

    /**
     * Saran kategori label video default sesuai PRD Bagian 4.
     *
     * @var list<string>
     */
    private const DEFAULT_CATEGORY_SUGGESTIONS = [
        'Dokumenter',
        'Aftermovie',
        'Reels/Short',
        'Profil',
        'Liputan Kegiatan',
    ];

    public function __construct(
        private readonly VideoService $videoService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $categoryLabel = trim((string) $request->query('category_label', ''));
        $status = strtolower(trim((string) $request->query('status', '')));
        $perPage = $this->resolvePerPage($request, self::PER_PAGE_OPTIONS, self::DEFAULT_PER_PAGE);

        if (! in_array($status, ['published', 'draft', 'pending_clearance'], true)) {
            $status = '';
        }

        $videos = Video::query()
            ->select([
                'id',
                'title',
                'slug',
                'category_label',
                'embed_url',
                'video_path',
                'thumbnail_path',
                'duration',
                'creator_role',
                'is_featured',
                'status',
                'is_cleared_for_public',
                'sort_order',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.addcslashes($search, '\\%_').'%';

                $query->where(function (Builder $subQuery) use ($pattern): void {
                    $subQuery->where('title', 'like', $pattern)
                        ->orWhere('slug', 'like', $pattern)
                        ->orWhere('category_label', 'like', $pattern)
                        ->orWhere('creator_role', 'like', $pattern)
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
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();

        $categoryLabels = Video::cachedCategoryLabels();

        return view('admin.videos.index', [
            'videos' => $videos,
            'categoryLabels' => $categoryLabels,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'defaultPerPage' => self::DEFAULT_PER_PAGE,
            'filters' => [
                'search' => $search,
                'category_label' => $categoryLabel,
                'status' => $status,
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
            'categorySuggestions' => $this->categorySuggestions(),
            'currentFeatured' => $currentFeatured,
            'maxUploadKb' => (int) config('media.max_upload_kb', 10240),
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
            'maxUploadKb' => (int) config('media.max_upload_kb', 10240),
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
     * @return list<string>
     */
    private function categorySuggestions(): array
    {
        $existing = Video::cachedCategoryLabels()
            ->map(static fn (mixed $label): string => trim((string) $label))
            ->filter(static fn (string $label): bool => $label !== '')
            ->all();

        return array_values(array_unique(array_merge(self::DEFAULT_CATEGORY_SUGGESTIONS, $existing)));
    }
}
