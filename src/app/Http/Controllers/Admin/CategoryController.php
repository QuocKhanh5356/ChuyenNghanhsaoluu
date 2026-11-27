<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Http\Requests\Admin\RecordActionRequest;
use App\Models\Category;
use App\Models\Place;
use App\Services\AdminCategoryService;
use App\Support\AdminRecordVersion;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'place_q' => ['nullable', 'string', 'max:200'],
            'category_id' => ['nullable', 'integer', 'exists:loai_tien_ich,id'],
            'status' => ['nullable', Rule::in(['approved', 'pending', 'rejected'])],
            'places_page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);
        $query = Category::query()->withCount(['places as places_count' => fn ($query) => $query->withTrashed()]);
        if (($keyword = $filters['q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
            $query->where(function ($query) use ($pattern): void {
                $query->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])->orWhereRaw("slug LIKE ? ESCAPE '!'", [$pattern]);
            });
        }

        $places = Place::query()->with(['category', 'images']);
        if (($keyword = $filters['place_q'] ?? '') !== '') {
            $pattern = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $keyword).'%';
            $places->where(fn ($search) => $search->whereRaw("dia_diem.name LIKE ? ESCAPE '!'", [$pattern])
                ->orWhereRaw("dia_diem.address LIKE ? ESCAPE '!'", [$pattern]));
        }
        if (! empty($filters['category_id'])) {
            $places->where('category_id', $filters['category_id']);
        }
        if (! empty($filters['status'])) {
            $places->where('status', $filters['status']);
        }

        return view('admin.categories.index', [
            'categories' => $query->orderBy('name')->paginate(12)->withQueryString(),
            'categoryOptions' => Category::orderBy('name')->get(['id', 'name', 'is_active']),
            'places' => $places->orderByDesc('id')->paginate(12, ['*'], 'places_page')->withQueryString()->fragment('managed-places'),
            'trash' => false,
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.form', ['category' => new Category, 'revision' => null]);
    }

    public function store(CategoryRequest $request, AdminCategoryService $service): RedirectResponse
    {
        $service->save($request->validated());

        return to_route('admin.categories.index')->with('status', 'Đã thêm danh mục.');
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.form', ['category' => $category, 'revision' => AdminRecordVersion::token($category)]);
    }

    public function update(CategoryRequest $request, Category $category, AdminCategoryService $service): RedirectResponse
    {
        $service->save($request->validated(), $category);

        return to_route('admin.categories.index')->with('status', 'Đã cập nhật danh mục. Trạng thái hoạt động được áp dụng ngay trên trang tra cứu.');
    }

    public function destroy(RecordActionRequest $request, Category $category, AdminCategoryService $service): RedirectResponse
    {
        $service->delete($category, $request->validated('revision'));

        return to_route('admin.categories.index')->with('status', 'Đã xóa danh mục chưa có địa điểm.');
    }

    public function status(RecordActionRequest $request, Category $category, AdminCategoryService $service): JsonResponse|RedirectResponse
    {
        $category = $service->setActive($category, (bool) $request->validated('is_active'), $request->validated('revision'));
        if ($request->expectsJson()) {
            return response()->json(['is_active' => $category->is_active, 'revision' => AdminRecordVersion::token($category)]);
        }

        return to_route('admin.categories.index')->with('status', $category->is_active ? 'Dịch vụ đã hoạt động.' : 'Đã tạm dừng dịch vụ.');
    }
}
