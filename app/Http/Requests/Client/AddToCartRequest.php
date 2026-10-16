<?php

namespace App\Http\Requests\Client;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Thêm một biến thể (màu + size) vào giỏ, gửi bằng fetch từ cart.js. · [TV3]
 * Giá KHÔNG có trong dữ liệu gửi lên: server tự lấy giá trong CSDL.
 */
class AddToCartRequest extends FormRequest
{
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
            'product_variant_id' => ['required', 'integer', Rule::exists('product_variants', 'id')],
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('shop.max_quantity_per_item')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'product_variant_id.required' => 'Bạn chọn màu và size giúp Bloomie nhé.',
            'product_variant_id.exists' => 'Phân loại sản phẩm này không còn tồn tại.',
            'quantity.max' => 'Mỗi sản phẩm chỉ mua tối đa :max chiếc trong một đơn.',
        ];
    }

    protected function prepareForValidation(): void
    {
        // Nút "size nhanh" trên thẻ sản phẩm không gửi số lượng: mặc định 1
        $this->mergeIfMissing(['quantity' => 1]);
    }
}
