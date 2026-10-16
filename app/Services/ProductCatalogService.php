<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Arr;

/**
 * Truy vấn sản phẩm cho phía khách hàng: lọc, sắp xếp, tìm kiếm, gợi ý, sản phẩm liên quan,
 * sản phẩm đã xem, các khối của trang chủ. · [TV2]
 *
 * VÌ SAO tách thành Service: cùng một logic lọc dùng ở 3 nơi (trang tất cả sản phẩm, trang danh mục,
 * API lọc bằng AJAX). Để trong Controller thì phải chép lại 3 lần, sửa một chỗ dễ quên chỗ khác.
 */
class ProductCatalogService
{
    /**
     * Quan hệ cần nạp sẵn để vẽ thẻ sản phẩm (ảnh thứ 2 khi rê chuột, size, chấm màu) mà không phát sinh N+1 query.
     */
    public const CARD_RELATIONS = ['images', 'variants'];

    public const SORTS = [
        'newest' => 'Mới nhất',
        'best_selling' => 'Bán chạy',
        'price_asc' => 'Giá tăng dần',
        'price_desc' => 'Giá giảm dần',
    ];

    /**
     * Khoảng giá có sẵn trong bộ lọc; khóa (VD "300-500") chính là giá trị trên URL ?price=300-500.
     *
     * @var array<string, array{label: string, min: int|null, max: int|null}>
     */
    public const PRICE_RANGES = [
        'under-300' => ['label' => 'Dưới 300.000₫', 'min' => null, 'max' => 299999],
        '300-500' => ['label' => '300.000₫ đến 500.000₫', 'min' => 300000, 'max' => 500000],
        '500-800' => ['label' => '500.000₫ đến 800.000₫', 'min' => 500000, 'max' => 800000],
        'over-800' => ['label' => 'Trên 800.000₫', 'min' => 800000, 'max' => null],
    ];

    private const RECENTLY_VIEWED_KEY = 'recently_viewed';

    private const RECENTLY_VIEWED_LIMIT = 8;

    /**
     * Danh sách sản phẩm đang bán theo bộ lọc, 12 sản phẩm mỗi trang.
     *
     * @param  array{q: string|null, price: string|null, sizes: list<string>, colors: list<string>, sale: bool, sort: string}  $filters
     */
    public function paginate(array $filters, ?Category $category = null): LengthAwarePaginator
    {
        $query = Product::query()->active()->with(self::CARD_RELATIONS);

        if ($category !== null) {
            $query->inCategory($category);
        }

        if ($filters['q'] !== null) {
            $query->where($this->nameContains($filters['q']));
        }

        if ($filters['sale']) {
            $query->onSale();
        }

        if ($filters['price'] !== null) {
            $range = self::PRICE_RANGES[$filters['price']];

            // Lọc theo giá KHÁCH THỰC TRẢ (giá sale nếu đang giảm), không phải giá gốc
            $query->when($range['min'] !== null, fn (Builder $q) => $q->whereRaw(Product::FINAL_PRICE_SQL.' >= ?', [$range['min']]))
                ->when($range['max'] !== null, fn (Builder $q) => $q->whereRaw(Product::FINAL_PRICE_SQL.' <= ?', [$range['max']]));
        }

        if ($filters['sizes'] !== [] || $filters['colors'] !== []) {
            // Phải là CÙNG MỘT biến thể còn hàng thỏa cả size lẫn màu: chọn "M" + "Hồng phấn" thì
            // sản phẩm có M màu đen và S màu hồng không được tính
            $query->whereHas('variants', function (Builder $variant) use ($filters): void {
                $variant->inStock()
                    ->when($filters['sizes'] !== [], fn (Builder $q) => $q->whereIn('size', $filters['sizes']))
                    ->when($filters['colors'] !== [], fn (Builder $q) => $q->whereIn('color', $filters['colors']));
            });
        }

        $this->applySort($query, $filters['sort']);

        return $query->paginate(config('shop.per_page'));
    }

    /**
     * Dữ liệu cho cột bộ lọc: danh mục, màu đang có hàng, size, khoảng giá.
     *
     * @return array{categories: Collection<int, Category>, colors: Collection<int, ProductVariant>, sizes: list<string>, priceRanges: array<string, array{label: string, min: int|null, max: int|null}>}
     */
    public function filterOptions(): array
    {
        return [
            'categories' => Category::roots()->ordered()->with('children')->get(),
            // GROUP BY màu: mỗi màu chỉ hiện 1 chấm dù xuất hiện ở nhiều sản phẩm
            'colors' => ProductVariant::query()
                ->whereHas('product', fn (Builder $q) => $q->active())
                ->selectRaw('color, MIN(color_hex) AS color_hex')
                ->groupBy('color')
                ->orderBy('color')
                ->get(),
            'sizes' => ProductVariant::SIZES,
            'priceRanges' => self::PRICE_RANGES,
        ];
    }

    /**
     * Các "chip" bộ lọc đang áp dụng, mỗi chip kèm URL đã bỏ đúng điều kiện đó (bấm để gỡ lọc).
     *
     * @param  array{q: string|null, price: string|null, sizes: list<string>, colors: list<string>, sale: bool, sort: string}  $filters
     * @return list<array{label: string, url: string}>
     */
    public function activeFilterChips(array $filters, string $pageUrl): array
    {
        $query = array_filter([
            'q' => $filters['q'],
            'price' => $filters['price'],
            'sizes' => $filters['sizes'],
            'colors' => $filters['colors'],
            'sale' => $filters['sale'] ? 1 : null,
            'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
        ], fn ($value): bool => $value !== null && $value !== []);

        $urlWithout = function (string $key, ?string $value = null) use ($query, $pageUrl): string {
            $next = $query;

            if ($value === null) {
                unset($next[$key]);
            } else {
                $next[$key] = array_values(array_diff($next[$key], [$value]));
            }

            $queryString = Arr::query(array_filter($next, fn ($item): bool => $item !== []));

            return $queryString !== '' ? "{$pageUrl}?{$queryString}" : $pageUrl;
        };

        $chips = [];

        if ($filters['q'] !== null) {
            $chips[] = ['label' => "“{$filters['q']}”", 'url' => $urlWithout('q')];
        }

        if ($filters['price'] !== null) {
            $chips[] = ['label' => self::PRICE_RANGES[$filters['price']]['label'], 'url' => $urlWithout('price')];
        }

        foreach ($filters['sizes'] as $size) {
            $chips[] = ['label' => "Size {$size}", 'url' => $urlWithout('sizes', $size)];
        }

        foreach ($filters['colors'] as $color) {
            $chips[] = ['label' => $color, 'url' => $urlWithout('colors', $color)];
        }

        if ($filters['sale']) {
            $chips[] = ['label' => 'Đang giảm giá', 'url' => $urlWithout('sale')];
        }

        return $chips;
    }

    /**
     * Danh mục gốc cho lưới "Danh mục nổi bật", kèm số sản phẩm đang bán (gồm cả danh mục con).
     *
     * @return Collection<int, Category>
     */
    public function featuredCategories(int $limit = 5): Collection
    {
        $onlyActive = fn (Builder $query) => $query->where('products.is_active', true);

        return Category::roots()
            ->ordered()
            ->withCount(['products' => $onlyActive, 'childProducts' => $onlyActive])
            ->take($limit)
            ->get();
    }

    /**
     * @return Collection<int, Product>
     */
    public function newArrivals(int $limit = 10): Collection
    {
        return Product::active()->with(self::CARD_RELATIONS)->latest()->latest('id')->take($limit)->get();
    }

    /**
     * Bán chạy nhất tính từ số lượng thật trong các đơn HOÀN THÀNH (scope withSoldQuantity).
     *
     * @return Collection<int, Product>
     */
    public function bestSellers(int $limit = 8): Collection
    {
        return Product::active()
            ->with(self::CARD_RELATIONS)
            ->withSoldQuantity()
            ->orderByDesc('sold_quantity')
            ->latest()
            ->take($limit)
            ->get();
    }

    /**
     * Sản phẩm đang giảm giá, giảm sâu nhất xếp trước.
     *
     * @return Collection<int, Product>
     */
    public function flashSale(int $limit = 4): Collection
    {
        return Product::active()
            ->onSale()
            ->with(self::CARD_RELATIONS)
            // Nhân 1.0 để CSDL chia số thực, nếu không phép chia số nguyên sẽ làm tròn mọi tỉ lệ về 0
            ->orderByRaw('(products.price - products.sale_price) * 1.0 / products.price DESC')
            ->take($limit)
            ->get();
    }

    /**
     * Lookbook "Shop the look": thay slug sản phẩm trong config/home.php bằng model thật,
     * bỏ qua chấm hotspot trỏ tới sản phẩm đã bị ẩn hoặc xóa.
     *
     * @param  list<array{title: string, caption: string, image: string, seed: string, hotspots: list<array{product: string, x: int, y: int}>}>  $looks
     * @return list<array<string, mixed>>
     */
    public function lookbook(array $looks): array
    {
        $slugs = collect($looks)->pluck('hotspots')->flatten(1)->pluck('product')->unique()->values();
        $products = Product::active()->with(self::CARD_RELATIONS)->whereIn('slug', $slugs)->get()->keyBy('slug');

        return collect($looks)->map(fn (array $look): array => [
            ...$look,
            'hotspots' => collect($look['hotspots'])
                ->filter(fn (array $spot): bool => $products->has($spot['product']))
                ->map(fn (array $spot): array => [...$spot, 'product' => $products[$spot['product']]])
                ->values()
                ->all(),
        ])->all();
    }

    /**
     * Sản phẩm liên quan: ưu tiên cùng danh mục con, thiếu thì lấy thêm trong cùng danh mục cha.
     * Yêu cầu $product đã nạp quan hệ category.parent.
     *
     * @return Collection<int, Product>
     */
    public function related(Product $product, int $limit = 4): Collection
    {
        $related = Product::active()
            ->with(self::CARD_RELATIONS)
            ->whereKeyNot($product->id)
            ->where('category_id', $product->category_id)
            ->latest()
            ->take($limit)
            ->get();

        $parent = $product->category->parent;

        if ($related->count() >= $limit || $parent === null) {
            return $related;
        }

        $more = Product::active()
            ->with(self::CARD_RELATIONS)
            ->whereKeyNot([$product->id, ...$related->modelKeys()])
            ->inCategory($parent)
            ->latest()
            ->take($limit - $related->count())
            ->get();

        return $related->concat($more);
    }

    /**
     * Ghi nhớ sản phẩm vừa xem vào session (mảng id, mới nhất đứng đầu, tối đa 8).
     */
    public function rememberViewed(Product $product): void
    {
        $ids = collect(session(self::RECENTLY_VIEWED_KEY, []))
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === $product->id)
            ->prepend($product->id)
            ->take(self::RECENTLY_VIEWED_LIMIT)
            ->values()
            ->all();

        session([self::RECENTLY_VIEWED_KEY => $ids]);
    }

    /**
     * Sản phẩm đã xem gần đây theo đúng thứ tự xem (mới nhất trước), trừ sản phẩm đang xem.
     *
     * @return Collection<int, Product>
     */
    public function recentlyViewed(?Product $except = null, int $limit = 4): Collection
    {
        $ids = collect(session(self::RECENTLY_VIEWED_KEY, []))
            ->map(fn ($id): int => (int) $id)
            ->reject(fn (int $id): bool => $id === $except?->id)
            ->take($limit)
            ->values();

        if ($ids->isEmpty()) {
            return new Collection;
        }

        // whereKey trả về theo thứ tự id trong bảng, nên sắp lại theo thứ tự trong session
        $products = Product::active()->with(self::CARD_RELATIONS)->whereKey($ids)->get()->keyBy('id');

        return new Collection($ids->map(fn (int $id): ?Product => $products->get($id))->filter()->values()->all());
    }

    /**
     * Gợi ý khi gõ ô tìm kiếm: tên BẮT ĐẦU bằng từ khóa xếp trước tên chỉ CHỨA từ khóa.
     *
     * @return Collection<int, Product>
     */
    public function suggest(string $keyword, int $limit = 6): Collection
    {
        $variants = $this->keywordVariants($keyword);
        $startsWith = implode(' OR ', array_fill(0, count($variants), 'products.name LIKE ?'));

        return Product::active()
            ->with('category')
            ->where($this->nameContains($keyword))
            ->orderByRaw(
                "CASE WHEN {$startsWith} THEN 0 ELSE 1 END",
                array_map(fn (string $variant): string => $this->escapeLike($variant).'%', $variants),
            )
            ->latest()
            ->take($limit)
            ->get();
    }

    public function countMatching(string $keyword): int
    {
        return Product::active()->where($this->nameContains($keyword))->count();
    }

    /**
     * Điểm trung bình, tổng số và phân bố số sao của các đánh giá đang hiển thị.
     * SQL: SELECT rating, COUNT(*) AS total FROM reviews WHERE product_id = ? AND is_visible = 1 GROUP BY rating
     *
     * @return array{average: float, total: int, distribution: array<int, int>}
     */
    public function reviewSummary(Product $product): array
    {
        $counts = $product->visibleReviews()
            ->selectRaw('rating, COUNT(*) AS total')
            ->groupBy('rating')
            ->pluck('total', 'rating');

        $total = (int) $counts->sum();
        $average = $total > 0
            ? round($counts->map(fn ($count, $rating): int => (int) $count * (int) $rating)->sum() / $total, 1)
            : 0.0;

        $distribution = [];

        foreach ([5, 4, 3, 2, 1] as $stars) {
            $distribution[$stars] = (int) ($counts[$stars] ?? 0);
        }

        return ['average' => $average, 'total' => $total, 'distribution' => $distribution];
    }

    private function applySort(Builder $query, string $sort): void
    {
        match ($sort) {
            'price_asc' => $query->orderByRaw(Product::FINAL_PRICE_SQL.' ASC'),
            'price_desc' => $query->orderByRaw(Product::FINAL_PRICE_SQL.' DESC'),
            'best_selling' => $query->withSoldQuantity()->orderByDesc('sold_quantity'),
            default => $query->latest(),
        };

        // Sắp xếp phụ theo id để 2 sản phẩm cùng giá không đổi chỗ giữa các trang
        $query->orderByDesc('products.id');
    }

    /**
     * Điều kiện "tên sản phẩm chứa từ khóa", dùng trong where() nên các OR được bọc trong ngoặc.
     *
     * VÌ SAO cần nhiều cách viết: collation utf8mb4_unicode_ci đã coi a = á = â = ạ nên "dam lua" khớp "dầm lụa",
     * nhưng lại coi "d" và "đ" là 2 chữ cái khác nhau, nên khách gõ không dấu "dam lua" sẽ không ra "Đầm lụa".
     * Thử thêm các cách viết đổi "d" thành "đ" chạy được trên cả MySQL lẫn MariaDB, không phải đổi collation.
     *
     * @return Closure(Builder): void
     */
    private function nameContains(string $keyword): Closure
    {
        $variants = $this->keywordVariants($keyword);

        return function (Builder $query) use ($variants): void {
            foreach ($variants as $variant) {
                $query->orWhere('products.name', 'like', '%'.$this->escapeLike($variant).'%');
            }
        };
    }

    /**
     * Các cách viết của từ khóa khi mỗi chữ "d" có thể là "đ": "do dam" thành do dam, do đam, đo dam, đo đam.
     * Chỉ xét 3 chữ "d" đầu tiên nên có tối đa 2³ = 8 cách viết, câu SQL không phình to khi khách gõ dài.
     *
     * @return list<string>
     */
    private function keywordVariants(string $keyword): array
    {
        $variants = [''];
        $branches = 0;

        foreach (mb_str_split($keyword) as $character) {
            $choices = [$character];

            // Không cần phân biệt "đ" hoa hay thường: collation _ci coi "Đ" và "đ" là một
            if (($character === 'd' || $character === 'D') && $branches < 3) {
                $choices[] = 'đ';
                $branches++;
            }

            $next = [];

            foreach ($variants as $prefix) {
                foreach ($choices as $choice) {
                    $next[] = $prefix.$choice;
                }
            }

            $variants = $next;
        }

        return $variants;
    }

    /**
     * % và _ là ký tự đại diện của LIKE: khách gõ "50%" thì phải tìm đúng chuỗi "50%",
     * không phải "mọi thứ bắt đầu bằng 50".
     */
    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
