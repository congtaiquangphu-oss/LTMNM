<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\ProductFilterRequest;
use App\Models\Category;
use App\Models\Product;
use App\Services\ProductCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * Danh sách, danh mục, chi tiết sản phẩm, API lọc và xem nhanh. · [TV2]
 * Controller chỉ nhận request, gọi ProductCatalogService, trả view hoặc JSON.
 */
class ProductController extends Controller
{
    public function __construct(private readonly ProductCatalogService $catalog) {}

    /**
     * /san-pham: tất cả sản phẩm, có thể kèm ?q= tìm kiếm và ?category= lọc danh mục.
     */
    public function index(ProductFilterRequest $request): View|RedirectResponse
    {
        $filters = $request->filters();
        $category = $this->findCategory($filters['category']);

        // /san-pham?category=ao → /danh-muc/ao: mỗi danh mục chỉ có MỘT địa chỉ, tốt cho SEO
        if ($category !== null) {
            $query = Arr::query(Arr::except($request->query(), ['category', 'page']));

            return redirect()->to(route('categories.show', $category->slug).($query !== '' ? "?{$query}" : ''));
        }

        return $this->listing($filters, null, route('products.index'));
    }

    /**
     * /danh-muc/{slug}: route model binding theo slug, danh mục không tồn tại thì Laravel trả 404.
     */
    public function category(ProductFilterRequest $request, Category $category): View
    {
        return $this->listing($request->filters(), $category, route('categories.show', $category->slug));
    }

    /**
     * API cho filters.js: trả HTML lưới sản phẩm dựng sẵn bằng Blade.
     *
     * VÌ SAO trả HTML thay vì JSON từng sản phẩm: thẻ sản phẩm chỉ có MỘT bản mẫu là <x-product-card>,
     * JS không phải dựng lại thẻ bằng tay nên giao diện tải trang và giao diện lọc luôn giống hệt nhau.
     */
    public function filter(ProductFilterRequest $request): JsonResponse
    {
        $filters = $request->filters();
        $category = $this->findCategory($filters['category']);
        $pageUrl = $category ? route('categories.show', $category->slug) : route('products.index');

        $products = $this->catalog->paginate($filters, $category)
            ->withPath($pageUrl)
            // Trang danh mục đã có slug trên đường dẫn nên bỏ tham số category khỏi link phân trang
            ->appends(Arr::except($request->query(), ['page', 'category']));

        return response()->json([
            'html' => view('client.products._results', [
                'products' => $products,
                'filters' => $filters,
                'activeFilters' => $this->catalog->activeFilterChips($filters, $pageUrl),
                'pageUrl' => $pageUrl,
            ])->render(),
            'total' => $products->total(),
            'title' => $this->listingTitle($filters, $category),
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load([
            'category.parent',
            'images',
            'variants' => fn ($query) => $query->orderBySize()->orderBy('color'),
            'visibleReviews' => fn ($query) => $query->with('user')->latest()->take(6),
        ]);

        // Lấy danh sách đã xem TRƯỚC khi ghi nhớ sản phẩm hiện tại
        $recentlyViewed = $this->catalog->recentlyViewed($product);
        $this->catalog->rememberViewed($product);

        return view('client.products.show', [
            'product' => $product,
            'reviewSummary' => $this->catalog->reviewSummary($product),
            'related' => $this->catalog->related($product),
            'recentlyViewed' => $recentlyViewed,
        ]);
    }

    /**
     * API xem nhanh: HTML rút gọn của trang chi tiết, mở trong modal ở trang danh sách.
     */
    public function quickView(Product $product): JsonResponse
    {
        abort_unless($product->is_active, 404);

        $product->load([
            'images',
            'variants' => fn ($query) => $query->orderBySize()->orderBy('color'),
        ]);

        return response()->json([
            'html' => view('client.products._quick-view', ['product' => $product])->render(),
        ]);
    }

    /**
     * @param  array{q: string|null, category: string|null, price: string|null, sizes: list<string>, colors: list<string>, sale: bool, sort: string}  $filters
     */
    private function listing(array $filters, ?Category $category, string $pageUrl): View
    {
        // parent.children: danh mục cùng cấp, hiện thành dãy chip để chuyển nhanh (VD Đầm dự tiệc ↔ Đầm công sở)
        $category?->load(['parent.children', 'children']);

        return view('client.products.index', [
            'products' => $this->catalog->paginate($filters, $category)->withQueryString(),
            'filters' => $filters,
            'activeFilters' => $this->catalog->activeFilterChips($filters, $pageUrl),
            'category' => $category,
            'pageUrl' => $pageUrl,
            'title' => $this->listingTitle($filters, $category),
            ...$this->catalog->filterOptions(),
        ]);
    }

    private function findCategory(?string $slug): ?Category
    {
        return $slug === null ? null : Category::where('slug', $slug)->first();
    }

    /**
     * @param  array{q: string|null}  $filters
     */
    private function listingTitle(array $filters, ?Category $category): string
    {
        return match (true) {
            $filters['q'] !== null => "Kết quả cho “{$filters['q']}”",
            $category !== null => $category->name,
            default => 'Tất cả sản phẩm',
        };
    }
}
