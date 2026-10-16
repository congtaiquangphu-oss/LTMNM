<?php

namespace App\Http\Requests\Admin;

use App\Models\ProductVariant;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Thêm / sửa sản phẩm kèm ảnh và biến thể. Dùng chung cho store và update. · [TV4]
 * Quyền admin do middleware của nhóm route /admin kiểm tra.
 */
class ProductRequest extends FormRequest
{
    public const MAX_IMAGES = 8;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('products', 'slug')->ignore($this->route('product'))],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'description' => ['nullable', 'string', 'max:5000'],
            'material' => ['nullable', 'string', 'max:2000'],
            'price' => ['required', 'integer', 'min:1000', 'max:100000000'],
            'sale_price' => ['nullable', 'integer', 'min:1000', 'lt:price'],
            'is_active' => ['boolean'],
            'is_featured' => ['boolean'],
            'images' => ['nullable', 'array', 'max:'.self::MAX_IMAGES],
            // mimes kiểm tra NỘI DUNG file (MIME thật), không tin phần đuôi trong tên file
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'image_order' => ['nullable', 'array'],
            'image_order.*' => ['integer'],
            'variants' => ['required', 'array', 'min:1', 'max:30'],
            'variants.*.id' => ['nullable', 'integer'],
            'variants.*.size' => ['required', Rule::in(ProductVariant::SIZES)],
            'variants.*.color' => ['required', 'string', 'max:50'],
            'variants.*.color_hex' => ['required', 'regex:/^#[0-9A-F]{6}$/'],
            'variants.*.sku' => ['nullable', 'string', 'max:50', 'alpha_dash', 'distinct', $this->skuIsUnique()],
            'variants.*.stock' => ['required', 'integer', 'min:0', 'max:100000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sale_price.lt' => 'Giá khuyến mãi phải nhỏ hơn giá gốc.',
            'images.max' => 'Mỗi lần chỉ tải lên tối đa :max ảnh.',
            'images.*.image' => 'File tải lên phải là ảnh.',
            'images.*.mimes' => 'Ảnh chỉ nhận định dạng JPG, PNG hoặc WEBP.',
            'images.*.max' => 'Mỗi ảnh tối đa 2MB.',
            'variants.required' => 'Sản phẩm cần ít nhất 1 biến thể (size và màu).',
            'variants.min' => 'Sản phẩm cần ít nhất 1 biến thể (size và màu).',
            'variants.*.color_hex.regex' => 'Mã màu phải có dạng #RRGGBB, VD #F4C2C2.',
            'variants.*.sku.distinct' => 'Hai dòng biến thể đang dùng chung một mã SKU.',
        ];
    }

    /**
     * Kiểm tra thêm sau các rule: 2 dòng trùng cả size lẫn màu (bảng có ràng buộc unique(product_id, size, color)).
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $seen = [];

                foreach ((array) $this->input('variants', []) as $index => $variant) {
                    $key = ($variant['size'] ?? '').'|'.mb_strtolower((string) ($variant['color'] ?? ''));

                    if (isset($seen[$key])) {
                        $validator->errors()->add("variants.{$index}.color", 'Dòng '.($index + 1).' trùng size và màu với dòng '.($seen[$key] + 1).'.');
                    }

                    $seen[$key] ??= $index;
                }
            },
        ];
    }

    /**
     * Cột của bảng products (không gồm ảnh, biến thể).
     *
     * @return array<string, mixed>
     */
    public function productData(): array
    {
        return $this->safe()->only([
            'name', 'slug', 'category_id', 'description', 'material', 'price', 'sale_price', 'is_active', 'is_featured',
        ]);
    }

    /**
     * @return list<array{id: int|null, size: string, color: string, color_hex: string, sku: string|null, stock: int}>
     */
    public function variantRows(): array
    {
        return $this->validated('variants');
    }

    /**
     * @return list<UploadedFile>
     */
    public function newImages(): array
    {
        return array_values($this->file('images', []));
    }

    /**
     * @return list<int>
     */
    public function imageOrder(): array
    {
        return array_map('intval', $this->validated('image_order') ?? []);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'slug' => filled($this->input('slug')) ? Str::slug((string) $this->input('slug')) : null,
            // Ô giá cho gõ theo thói quen "350.000" hoặc "350,000": bỏ mọi ký tự không phải số trước khi kiểm tra
            'price' => $this->digitsOnly('price'),
            'sale_price' => $this->digitsOnly('sale_price'),
            // Ô checkbox không được tick thì trình duyệt không gửi gì: coi như false
            'is_active' => $this->boolean('is_active'),
            'is_featured' => $this->boolean('is_featured'),
            // values(): JS xóa dòng giữa chừng làm chỉ số bị nhảy (0, 3, 7), đánh lại 0, 1, 2 cho thông báo lỗi khớp dòng
            'variants' => collect((array) $this->input('variants', []))
                ->filter(fn ($row): bool => is_array($row))
                ->map(fn (array $row): array => [
                    'id' => filled($row['id'] ?? null) ? $row['id'] : null,
                    'size' => $row['size'] ?? null,
                    'color' => trim((string) ($row['color'] ?? '')),
                    'color_hex' => Str::upper(trim((string) ($row['color_hex'] ?? ''))),
                    'sku' => filled($row['sku'] ?? null) ? Str::upper(trim((string) $row['sku'])) : null,
                    'stock' => $row['stock'] ?? null,
                ])
                ->values()
                ->all(),
        ]);
    }

    /**
     * SKU không được trùng với biến thể khác trong CSDL, trừ chính dòng đang sửa (cùng id).
     */
    private function skuIsUnique(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            if (blank($value)) {
                return;
            }

            $index = explode('.', $attribute)[1];
            $variantId = $this->input("variants.{$index}.id");

            $isTaken = ProductVariant::query()
                ->where('sku', $value)
                ->when($variantId, fn ($query) => $query->whereKeyNot($variantId))
                ->exists();

            if ($isTaken) {
                $fail("Mã SKU {$value} đã được dùng cho một biến thể khác.");
            }
        };
    }

    private function digitsOnly(string $key): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->input($key));

        return $digits !== '' ? $digits : null;
    }
}
