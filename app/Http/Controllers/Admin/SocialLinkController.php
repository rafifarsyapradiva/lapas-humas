<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSocialLinkRequest;
use App\Http\Requests\Admin\UpdateSocialLinkRequest;
use App\Models\SocialLink;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SocialLinkController extends Controller
{
    use ResolvesPerPage;

    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [10, 20, 50];

    private const DEFAULT_PER_PAGE = 10;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = strtolower(trim((string) $request->query('status', '')));
        $perPage = $this->resolvePerPage($request, self::PER_PAGE_OPTIONS, self::DEFAULT_PER_PAGE);

        if (! in_array($status, ['active', 'inactive'], true)) {
            $status = '';
        }

        $socialLinks = SocialLink::query()
            ->select(['id', 'platform', 'label', 'handle', 'url', 'is_active', 'sort_order', 'updated_at'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.addcslashes($search, '\\%_').'%';

                $query->where(function (Builder $subQuery) use ($pattern): void {
                    $subQuery->where('platform', 'like', $pattern)
                        ->orWhere('label', 'like', $pattern)
                        ->orWhere('handle', 'like', $pattern)
                        ->orWhere('url', 'like', $pattern);
                });
            })
            ->when($status === 'active', static function (Builder $query): void {
                $query->where('is_active', true);
            })
            ->when($status === 'inactive', static function (Builder $query): void {
                $query->where('is_active', false);
            })
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.social-links.index', [
            'socialLinks' => $socialLinks,
            'search' => $search,
            'status' => $status,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'defaultPerPage' => self::DEFAULT_PER_PAGE,
        ]);
    }

    public function create(): View
    {
        $nextSortOrder = ((int) SocialLink::query()->max('sort_order')) + 1;

        return view('admin.social-links.create', [
            'platformOptions' => SocialLink::platformSelectOptions(),
            'platformMeta' => SocialLink::PLATFORMS,
            'nextSortOrder' => $nextSortOrder,
        ]);
    }

    public function store(StoreSocialLinkRequest $request): RedirectResponse
    {
        $socialLink = SocialLink::query()->create($request->validated());
        SocialLink::clearPublicCache();

        return redirect()
            ->route('admin.social-links.index')
            ->with('success', sprintf('Tautan media sosial "%s" berhasil ditambahkan.', $socialLink->label));
    }

    public function edit(SocialLink $socialLink): View
    {
        return view('admin.social-links.edit', [
            'socialLink' => $socialLink,
            'platformOptions' => SocialLink::platformSelectOptions(),
            'platformMeta' => SocialLink::PLATFORMS,
        ]);
    }

    public function update(UpdateSocialLinkRequest $request, SocialLink $socialLink): RedirectResponse
    {
        $socialLink->update($request->validated());
        SocialLink::clearPublicCache();

        return redirect()
            ->route('admin.social-links.index')
            ->with('success', sprintf('Tautan media sosial "%s" berhasil diperbarui.', $socialLink->label));
    }

    public function toggle(SocialLink $socialLink): RedirectResponse
    {
        if (! $socialLink->is_active && $socialLink->safe_url === null) {
            return redirect()
                ->route('admin.social-links.edit', $socialLink)
                ->with(
                    'warning',
                    sprintf(
                        'Tautan "%s" belum dapat diaktifkan karena URL resmi (http:// atau https://) masih kosong. Lengkapi URL terlebih dahulu.',
                        $socialLink->label
                    )
                );
        }

        $socialLink->update([
            'is_active' => ! $socialLink->is_active,
        ]);
        SocialLink::clearPublicCache();

        $statusText = $socialLink->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('admin.social-links.index')
            ->with('success', sprintf('Tautan media sosial "%s" berhasil %s.', $socialLink->label, $statusText));
    }

    public function destroy(SocialLink $socialLink): RedirectResponse
    {
        $label = $socialLink->label;
        $socialLink->delete();
        SocialLink::clearPublicCache();

        return redirect()
            ->route('admin.social-links.index')
            ->with('success', sprintf('Tautan media sosial "%s" berhasil dihapus.', $label));
    }
}
