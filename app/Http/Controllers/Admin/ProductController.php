<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductAdminService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Quản lý sản phẩm: danh sách có tìm kiếm, lọc, phân trang; thêm, sửa kèm ảnh và biến thể; ẩn/hiện; xóa. · [TV4]
 * Phần ghi dữ liệu nhiều bảng và file ảnh nằm trong ProductAdminService.
 */
class ProductController extends Controller
{
    private const TOGGLE_FIELDS = [
        'is_active' => ['Đang bán', 'Đã ẩn'],
        'is_featured' => ['Nổi bật', 'Bỏ nổi bật'],
    ];

    public function __construct(private readonly ProductAdminService $products) {}

    public function index(Request $request): View
    {
        // valid(): chỉ giữ tham số hợp lệ, giá trị lạ trên URL bị bỏ qua thay vì báo lỗi
        $filters = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::in(['active', 'hidden', 'featured'])],
            'stock' => ['nullable', Rule::in(['low'])],
        ])->valid();

        $category = isset($filters['category']) ? Category::query()->find($filters['category']) : null;

        $products = Product::query()
            ->with('category.parent')
            // 2 truy vấn con thay cho việc nạp toàn bộ biến thể: tổng tồn kho và số biến thể sắp hết
            ->withSum('variants as total_stock', 'stock')
            ->withCount(['variants as low_stock_count' => fn (Builder $variant) => $variant->lowStock()])
            ->when($filters['q'] ?? null, fn (Builder $query, string $keyword) => $this->search($query, $keyword))
            ->when($category, fn (Builder $query, Category $category) => $query->inCategory($category))
            ->when(($filters['status'] ?? null) === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'hidden', fn (Builder $query) => $query->where('is_active', false))
            ->when(($filters['status'] ?? null) === 'featured', fn (Builder $query) => $query->where('is_featured', true))
            ->when(isset($filters['stock']), fn (Builder $query) => $query->whereHas('variants', fn (Builder $variant) => $variant->lowStock()))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::roots()->ordered()->with('children')->get(),
            'filters' => $filters,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'product' => new Product(['is_active' => true]),
            'categories' => Category::roots()->ordered()->with('children')->get(),
        ]);
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->products->create($request->productData(), $request->variantRows(), $request->newImages());

        return redirect()->route('admin.products.edit', $product)
            ->with('success', "Đã thêm sản phẩm “{$product->name}”.");
    }

    public function edit(Product $product): View
    {
        $product->load(['images', 'variants' => fn ($query) => $query->orderBySize()->orderBy('color')]);

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::roots()->ordered()->with('children')->get(),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $this->products->update(
            $product,
            $request->productData(),
            $request->variantRows(),
            $request->newImages(),
            $request->imageOrder(),
        );

        return redirect()->route('admin.products.edit', $product)
            ->with('success', "Đã lưu sản phẩm “{$product->name}”.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->products->delete($product);

        return redirect()->route('admin.products.index')
            ->with('success', "Đã xóa sản phẩm “{$product->name}” và các ảnh của sản phẩm.");
    }

    /**
     * Bật/tắt nhanh "đang bán" hoặc "nổi bật" ngay ở trang danh sách.
     */
    public function toggle(Request $request, Product $product): RedirectResponse
    {
        $field = $request->validate([
            'field' => ['required', Rule::in(array_keys(self::TOGGLE_FIELDS))],
        ])['field'];

        $isOn = $this->products->toggle($product, $field);
        [$onLabel, $offLabel] = self::TOGGLE_FIELDS[$field];

        return back()->with('success', "“{$product->name}”: ".($isOn ? $onLabel : $offLabel).'.');
    }

    public function destroyImage(ProductImage $image): RedirectResponse
    {
        $this->products->deleteImage($image);

        return back()->with('success', 'Đã xóa ảnh.');
    }

    /**
     * Tìm theo tên sản phẩm hoặc mã SKU của biến thể. % và _ trong từ khóa được escape (ký tự đại diện của LIKE).
     */
    private function search(Builder $query, string $keyword): Builder
    {
        $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword).'%';

        return $query->where(fn (Builder $inner) => $inner
            ->where('name', 'like', $pattern)
            ->orWhereHas('variants', fn (Builder $variant) => $variant->where('sku', 'like', $pattern)));
    }
}
