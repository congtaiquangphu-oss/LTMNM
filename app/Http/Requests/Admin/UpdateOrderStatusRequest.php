<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Quản trị viên chuyển trạng thái đơn. Ở đây chỉ kiểm tra giá trị hợp lệ; ĐÚNG LUỒNG hay không
 * do OrderService::changeStatus() kiểm tra bằng OrderStatus::canTransitionTo(). · [TV4]
 */
class UpdateOrderStatusRequest extends FormRequest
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
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'cancelled_reason' => ['nullable', 'string', 'max:255', 'required_if:status,'.OrderStatus::Cancelled->value],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cancelled_reason.required_if' => 'Hủy đơn cần ghi lý do để khách nắm được.',
        ];
    }

    public function nextStatus(): OrderStatus
    {
        return OrderStatus::from($this->validated('status'));
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['cancelled_reason' => trim((string) $this->input('cancelled_reason')) ?: null]);
    }
}
