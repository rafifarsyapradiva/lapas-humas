<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCategoryRequest;
use App\Http\Requests\Admin\UpdateCategoryRequest;
use App\Models\Category;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    use ResolvesPerPage;

    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [9, 18, 36];

    private const DEFAULT_PER_PAGE = 9;

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $perPage = $this->resolvePerPage($request, self::PER_PAGE_OPTIONS, self::DEFAULT_PER_PAGE);

        $categories = Category::query()
            ->select(['id', 'name', 'slug', 'description', 'sort_order'])
            ->withCount(['albums', 'videos'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = '%'.addcslashes($search, '\\%_').'%';

                $query->where(function (Builder $subQuery) use ($pattern): void {
                    $subQuery->where('name', 'like', $pattern)
                        ->orWhere('slug', 'like', $pattern)
                        ->orWhere('description', 'like', $pattern);
                });
            })
            ->ordered()
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'defaultPerPage' => self::DEFAULT_PER_PAGE,
        ]);
    }

    public function create(): View
    {
        $nextSortOrder = ((int) Category::query()->max('sort_order')) + 1;

        return view('admin.categories.create', [
            'nextSortOrder' => $nextSortOrder,
        ]);
    }

    public function store(StoreCategoryRequest $request): RedirectResponse
    {
        $category = Category::query()->create($request->validated());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', sprintf('Kategori "%s" berhasil ditambahkan.', $category->name));
    }

    public function edit(Category $category): View
    {
        $category->loadCount(['albums', 'videos']);

        return view('admin.categories.edit', [
            'category' => $category,
        ]);
    }

    public function update(UpdateCategoryRequest $request, Category $category): RedirectResponse
    {
        $category->update($request->validated());

        return redirect()
            ->route('admin.categories.index')
            ->with('success', sprintf('Kategori "%s" berhasil diperbarui.', $category->name));
    }

    public function destroy(Category $category): RedirectResponse
    {
        $albumsCount = $category->albums()->count();

        if ($albumsCount > 0) {
            return redirect()
                ->route('admin.categories.index')
                ->with(
                    'warning',
                    sprintf(
                        'Kategori "%s" tidak dapat dihapus karena masih digunakan oleh %d album dokumentasi. Pindahkan album terkait ke kategori lain terlebih dahulu.',
                        $category->name,
                        $albumsCount
                    )
                );
        }

        $categoryName = $category->name;

        try {
            $category->delete();
        } catch (QueryException) {
            return redirect()
                ->route('admin.categories.index')
                ->with(
                    'warning',
                    sprintf(
                        'Kategori "%s" tidak dapat dihapus karena masih terhubung dengan album dokumentasi. Pindahkan album terkait ke kategori lain terlebih dahulu.',
                        $categoryName
                    )
                );
        }

        return redirect()
            ->route('admin.categories.index')
            ->with('success', sprintf('Kategori "%s" berhasil dihapus.', $categoryName));
    }
}
