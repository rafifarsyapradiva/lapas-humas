<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\InstagramPostType;
use App\Enums\PublishStatus;
use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
use App\Http\Controllers\Admin\Concerns\ResolvesSortDirection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreInstagramHighlightRequest;
use App\Http\Requests\Admin\UpdateInstagramHighlightRequest;
use App\Models\InstagramHighlight;
use App\Services\InstagramHighlightService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\View\View;

class InstagramHighlightController extends Controller
{
    use ResolvesPerPage;
    use ResolvesSortDirection;

    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [9, 18, 36];

    private const DEFAULT_PER_PAGE = 9;

    public function __construct(
        private readonly InstagramHighlightService $instagramHighlightService
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $postType = strtolower(trim((string) $request->query('post_type', '')));
        $status = strtolower(trim((string) $request->query('status', '')));
        $sort = $this->resolveSortDirection($request);
        $perPage = $this->resolvePerPage($request, self::PER_PAGE_OPTIONS, self::DEFAULT_PER_PAGE);

        if (! in_array($postType, InstagramPostType::values(), true)) {
            $postType = '';
        }

        if (! in_array($status, ['published', 'draft', 'pending_clearance'], true)) {
            $status = '';
        }

        $highlights = InstagramHighlight::query()
            ->select([
                'id',
                'post_url',
                'post_type',
                'caption',
                'thumbnail_path',
                'posted_at',
                'sort_order',
                'status',
                'is_cleared_for_public',
                'created_at',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.addcslashes($search, '\\%_').'%';

                $query->where(function (Builder $subQuery) use ($pattern): void {
                    $subQuery->where('caption', 'like', $pattern)
                        ->orWhere('post_url', 'like', $pattern);
                });
            })
            ->when($postType !== '', static function (Builder $query) use ($postType): void {
                $query->where('post_type', $postType);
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

        return view('admin.instagram.index', [
            'highlights' => $highlights,
            'postTypes' => InstagramPostType::cases(),
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'defaultPerPage' => self::DEFAULT_PER_PAGE,
            'filters' => [
                'search' => $search,
                'post_type' => $postType,
                'status' => $status,
                'sort' => $sort,
                'per_page' => $perPage,
            ],
        ]);
    }

    public function create(): View
    {
        $nextSortOrder = ((int) InstagramHighlight::query()->max('sort_order')) + 1;

        return view('admin.instagram.create', [
            'postTypes' => InstagramPostType::cases(),
            'nextSortOrder' => $nextSortOrder,
            'defaultPostedAt' => now()->format('Y-m-d'),
            'maxUploadKb' => (int) config('media.max_upload_kb', 20480),
        ]);
    }

    public function store(StoreInstagramHighlightRequest $request): RedirectResponse
    {
        /** @var UploadedFile $thumbnail */
        $thumbnail = $request->file('thumbnail');

        $this->instagramHighlightService->create($request->validated(), $thumbnail);

        return redirect()
            ->route('admin.instagram.index')
            ->with('success', 'Highlight Instagram berhasil ditambahkan dengan thumbnail WebP lokal.');
    }

    public function edit(InstagramHighlight $instagram): View
    {
        return view('admin.instagram.edit', [
            'highlight' => $instagram,
            'postTypes' => InstagramPostType::cases(),
            'maxUploadKb' => (int) config('media.max_upload_kb', 20480),
        ]);
    }

    public function update(UpdateInstagramHighlightRequest $request, InstagramHighlight $instagram): RedirectResponse
    {
        $thumbnail = $request->file('thumbnail');

        $this->instagramHighlightService->update(
            $instagram,
            $request->validated(),
            $thumbnail instanceof UploadedFile ? $thumbnail : null
        );

        return redirect()
            ->route('admin.instagram.index')
            ->with('success', 'Perubahan highlight Instagram berhasil disimpan.');
    }

    public function destroy(InstagramHighlight $instagram): RedirectResponse
    {
        $this->instagramHighlightService->delete($instagram);

        return redirect()
            ->route('admin.instagram.index')
            ->with('success', 'Highlight Instagram beserta file thumbnail WebP terkait berhasil dihapus.');
    }
}
