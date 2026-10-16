<?php

namespace App\Http\Requests\Admin;

use App\Enums\CouponType;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Thêm / sửa mã giảm giá. Dùng chung cho store và update. · [TV4]
 * Không có used_count: số lượt đã dùng chỉ OrderService được tăng/giảm.
 */
class CouponRequest extends FormRequest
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
        $coupon = $this->route('coupon');

        return [
            'code' => ['required', 'string', 'max:30', 'alpha_dash', Rule::unique('coupons', 'code')->ignore($coupon)],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'integer', 'min:1', 'max:100000000'],
            'max_discount' => ['nullable', 'integer', 'min:1000', 'max:100000000'],
            'min_order' => ['required', 'integer', 'min:0', 'max:100000000'],
            // Mã đã dùng 12 lượt thì không thể giảm số lượt tối đa xuống dưới 12
            'max_uses' => ['nullable', 'integer', 'min:'.max(1, (int) $coupon?->used_count), 'max:1000000'],
            'starts_at' => ['nullable', 'date_format:Y-m-d'],
            'expires_at' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:starts_at'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.alpha_dash' => 'Mã chỉ gồm chữ không dấu, số, dấu gạch ngang hoặc gạch dưới, không có khoảng trắng.',
            'code.unique' => 'Mã này đã tồn tại.',
            'max_uses.min' => 'Số lượt tối đa không được nhỏ hơn :min (số lượt đã dùng).',
            'expires_at.after_or_equal' => 'Ngày hết hạn phải sau hoặc bằng ngày bắt đầu.',
        ];
    }

    /**
     * Ràng buộc theo loại mã: phần trăm từ 1 đến 100, số tiền cố định từ 1.000₫.
     *
     * @return list<Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $value = (int) $this->input('value');

                if ($this->input('type') === CouponType::Percent->value && $value > 100) {
                    $validator->errors()->add('value', 'Mã giảm theo phần trăm chỉ được từ 1 đến 100.');
                }

                if ($this->input('type') === CouponType::Fixed->value && $value > 0 && $value < 1000) {
                    $validator->errors()->add('value', 'Số tiền giảm tối thiểu là 1.000₫.');
                }
            },
        ];
    }

    /**
     * Cột của bảng coupons. Ô ngày chỉ có ngày, không có giờ: bắt đầu tính từ 00:00:00,
     * hết hạn tính tới 23:59:59 để mã còn dùng được trọn ngày cuối (CouponService so sánh theo thời điểm).
     *
     * @return array<string, mixed>
     */
    public function couponData(): array
    {
        $data = $this->safe()->only(['code', 'type', 'value', 'max_discount', 'min_order', 'max_uses', 'is_active']);
        $data['starts_at'] = $this->filled('starts_at') ? Carbon::parse($this->validated('starts_at'))->startOfDay() : null;
        $data['expires_at'] = $this->filled('expires_at') ? Carbon::parse($this->validated('expires_at'))->endOfDay() : null;

        return $data;
    }

    protected function prepareForValidation(): void
    {
        $isFixed = $this->input('type') === CouponType::Fixed->value;

        $this->merge([
            'code' => Str::upper(trim((string) $this->input('code'))),
            'value' => $this->digitsOnly('value'),
            // Mức giảm tối đa chỉ có nghĩa với mã phần trăm
            'max_discount' => $isFixed ? null : $this->digitsOnly('max_discount'),
            'min_order' => $this->digitsOnly('min_order') ?? '0',
            'max_uses' => $this->digitsOnly('max_uses'),
            'is_active' => $this->boolean('is_active'),
        ]);
    }

    private function digitsOnly(string $key): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->input($key));

        return $digits !== '' ? $digits : null;
    }
}
