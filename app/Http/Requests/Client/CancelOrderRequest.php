<?php

namespace App\Http\Requests\Client;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Khách tự hủy đơn: chọn một lý do có sẵn hoặc "Lý do khác" rồi ghi rõ. · [TV3]
 * Quyền hủy (đúng chủ đơn, đơn còn "Chờ xác nhận") do OrderPolicy::cancel kiểm tra ở route.
 */
class CancelOrderRequest extends FormRequest
{
    /**
     * Lý do gợi ý sẵn: khách bấm chọn nhanh, admin cũng dễ thống kê vì sao khách hủy.
     */
    public const REASONS = [
        'change_variant' => 'Muốn đổi size hoặc màu khác',
        'change_address' => 'Muốn đổi địa chỉ hoặc số điện thoại nhận hàng',
        'wrong_order' => 'Đặt nhầm sản phẩm',
        'changed_mind' => 'Không còn nhu cầu mua nữa',
    ];

    public const OTHER = 'other';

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
            'cancelled_reason' => ['required', Rule::in([...array_keys(self::REASONS), self::OTHER])],
            'cancelled_reason_detail' => ['nullable', 'string', 'max:200', 'required_if:cancelled_reason,'.self::OTHER],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cancelled_reason.required' => 'Bạn chọn lý do hủy đơn giúp Bloomie nhé.',
            'cancelled_reason_detail.required_if' => 'Bạn ghi rõ lý do hủy đơn nhé.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['cancelled_reason_detail' => 'chi tiết lý do'];
    }

    /**
     * Câu lý do cuối cùng lưu vào orders.cancelled_reason, VD "Đặt nhầm sản phẩm: muốn lấy size M".
     */
    public function reasonText(): string
    {
        $key = $this->validated('cancelled_reason');
        $detail = trim((string) $this->validated('cancelled_reason_detail'));

        $text = $key === self::OTHER
            ? $detail
            : self::REASONS[$key].($detail !== '' ? ": {$detail}" : '');

        return Str::limit($text, 255, '');
    }
}
