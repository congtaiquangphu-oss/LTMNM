<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Quản lý danh mục 2 cấp (Route::resource, không có trang show). · [TV4]
 */
class CategoryController extends Controller
{
    public function __construct(private readonly ImageUploadService $images) {}

    public function index(): View
    {
        // 3 truy vấn cố định: danh mục gốc kèm số sản phẩm và số con, rồi toàn bộ danh mục con kèm số sản phẩm
        $categories = Category::roots()
            ->ordered()
            ->withCount(['products', 'children'])
            ->with(['children' => fn ($query) => $query->withCount('products')])
            ->get();

        return view('admin.categories.index', ['categories' => $categories]);
    }

    public function create(): View
    {
        return view('admin.categories.create', [
            'category' => new Category,
            'parents' => Category::roots()->ordered()->get(),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->categoryData();

        if ($request->hasFile('image')) {
            $data['image'] = $this->images->store($request->file('image'), 'categories');
        }

        $category = Category::create($data);

        return redirect()->route('admin.categories.index')
            ->with('success', "Đã thêm danh mục “{$category->name}”.");
    }

    public function edit(Category $category): View
    {
        return view('admin.categories.edit', [
            'category' => $category,
            'parents' => Category::roots()->ordered()->whereKeyNot($category->id)->get(),
        ]);
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->categoryData();
        $oldImage = $category->image;

        if ($request->hasFile('image')) {
            $data['image'] = $this->images->store($request->file('image'), 'categories');
        } elseif ($request->boolean('remove_image')) {
            $data['image'] = null;
        }

        $category->update($data);

        // Ảnh cũ chỉ bị xóa khi đã thay bằng ảnh khác hoặc bị gỡ, và chỉ xóa file admin từng tải lên
        if (array_key_exists('image', $data) && $oldImage !== $data['image']) {
            $this->images->delete($oldImage);
        }

        return redirect()->route('admin.categories.index')
            ->with('success', "Đã cập nhật danh mục “{$category->name}”.");
    }

    /**
     * Chặn xóa khi còn danh mục con hoặc còn sản phẩm, báo rõ lý do thay vì để CSDL báo lỗi khóa ngoại
     * (cả 2 khóa ngoại đều RESTRICT nên CSDL vẫn là lớp chặn cuối cùng).
     */
    public function destroy(Category $category): RedirectResponse
    {
        if ($category->children()->exists()) {
            return back()->with('error', "Danh mục “{$category->name}” còn danh mục con, hãy chuyển hoặc xóa các danh mục con trước.");
        }

        if ($category->products()->exists()) {
            return back()->with('error', "Danh mục “{$category->name}” còn sản phẩm, hãy chuyển sản phẩm sang danh mục khác trước.");
        }

        $category->delete();
        $this->images->delete($category->image);

        return redirect()->route('admin.categories.index')
            ->with('success', "Đã xóa danh mục “{$category->name}”.");
    }
}
