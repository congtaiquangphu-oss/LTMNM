<?php

namespace App\Http\Requests\Client;

use App\Models\ProductVariant;
use App\Services\ProductCatalogService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Bộ lọc trang danh sách sản phẩm (tham số GET trên URL). · [TV2]
 *
 * VÌ SAO "làm sạch" thay vì báo lỗi: URL bộ lọc ai cũng sửa tay được (?sort=abc). Nếu báo lỗi, Laravel
 * chuyển hướng về trang trước, mà trang trước lại chính là URL đó nên có thể lặp chuyển hướng mãi.
 * Vì vậy giá trị lạ bị bỏ qua khi làm sạch, sau đó rules() luôn hợp lệ.
 *
 * Bản đã làm sạch là một mảng RIÊNG (validationData), không ghi đè vào query string gốc,
 * để link phân trang chỉ mang đúng các tham số khách đã chọn.
 */
class ProductFilterRequest extends FormRequest
{
    /**
     * @var array{q: string|null, category: string|null, price: string|null, sizes: list<string>, colors: list<string>, sale: bool, sort: string}|null
     */
    private ?array $normalizedFilters = null;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:120'],
            'price' => ['nullable', Rule::in(array_keys(ProductCatalogService::PRICE_RANGES))],
            'sizes' => ['array'],
            'sizes.*' => [Rule::in(ProductVariant::SIZES)],
            'colors' => ['array', 'max:20'],
            'colors.*' => ['string', 'max:50'],
            'sale' => ['boolean'],
            'sort' => [Rule::in(array_keys(ProductCatalogService::SORTS))],
        ];
    }

    /**
     * Laravel kiểm tra rules() trên mảng này thay vì trên dữ liệu thô của request.
     *
     * @return array<string, mixed>
     */
    public function validationData(): array
    {
        return $this->filters();
    }

    /**
     * Bộ lọc đã làm sạch, đúng định dạng ProductCatalogService::paginate() cần.
     *
     * @return array{q: string|null, category: string|null, price: string|null, sizes: list<string>, colors: list<string>, sale: bool, sort: string}
     */
    public function filters(): array
    {
        return $this->normalizedFilters ??= $this->normalize();
    }

    /**
     * @return array{q: string|null, category: string|null, price: string|null, sizes: list<string>, colors: list<string>, sale: bool, sort: string}
     */
    private function normalize(): array
    {
        $keyword = Str::limit(trim((string) $this->query('q')), 100, '');
        $category = Str::limit(trim((string) $this->query('category')), 120, '');
        $price = (string) $this->query('price');
        $sort = (string) $this->query('sort');

        return [
            'q' => $keyword !== '' ? $keyword : null,
            'category' => $category !== '' ? $category : null,
            'price' => array_key_exists($price, ProductCatalogService::PRICE_RANGES) ? $price : null,
            // array_intersect giữ lại size hợp lệ theo đúng thứ tự S → Free, bỏ mọi giá trị khác
            'sizes' => array_values(array_intersect(ProductVariant::SIZES, (array) $this->query('sizes', []))),
            'colors' => collect((array) $this->query('colors', []))
                ->filter(fn ($color): bool => is_string($color) && $color !== '')
                ->map(fn (string $color): string => Str::limit($color, 50, ''))
                ->unique()
                ->take(20)
                ->values()
                ->all(),
            'sale' => $this->query('sale') === '1',
            'sort' => array_key_exists($sort, ProductCatalogService::SORTS) ? $sort : 'newest',
        ];
    }
}
