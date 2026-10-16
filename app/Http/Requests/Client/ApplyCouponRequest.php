<?php

namespace App\Http\Requests\Client;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Áp mã giảm giá. Ở đây chỉ kiểm tra định dạng; mã có tồn tại, còn hạn, còn lượt hay không
 * do CouponService kiểm tra. · [TV3]
 */
class ApplyCouponRequest extends FormRequest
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
            'coupon_code' => ['required', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'coupon_code.required' => 'Bạn nhập mã giảm giá trước khi bấm Áp dụng nhé.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['coupon_code' => trim((string) $this->input('coupon_code'))]);
    }
}
