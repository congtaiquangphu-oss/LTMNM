<?php

namespace App\Http\Requests\Client;

use App\Enums\PaymentMethod;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Form thanh toán: thông tin người nhận và phương thức thanh toán. · [TV3]
 *
 * Form KHÔNG gửi giá, tổng tiền hay danh sách sản phẩm: mọi con số do OrderService tính lại từ giỏ hàng
 * trong session và giá trong CSDL, nên sửa HTML để đổi giá cũng vô ích.
 */
class CheckoutRequest extends FormRequest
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
            'receiver_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^0[2-9]\d{8}$/'],
            'address' => ['required', 'string', 'min:10', 'max:255'],
            'note' => ['nullable', 'string', 'max:500'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'address.min' => 'Địa chỉ cần ghi rõ số nhà, đường, phường/xã và tỉnh/thành để shipper giao đúng chỗ.',
            'payment_method.required' => 'Bạn chọn phương thức thanh toán giúp Bloomie nhé.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'receiver_name' => trim((string) $this->input('receiver_name')),
            // "0938 111 222" hay "0938.111.222" đều được lưu thành "0938111222"
            'phone' => preg_replace('/\D/', '', (string) $this->input('phone')),
            'address' => trim((string) $this->input('address')),
            'note' => trim((string) $this->input('note')) ?: null,
        ]);
    }
}
