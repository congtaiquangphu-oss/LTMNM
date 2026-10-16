<?php

namespace App\Http\Requests\Client;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Viết hoặc sửa đánh giá sản phẩm. · [TV3]
 * Quyền đánh giá (đã nhận hàng, chưa đánh giá, đúng chủ đánh giá) do ReviewPolicy kiểm tra ở route.
 */
class ReviewRequest extends FormRequest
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
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rating.required' => 'Bạn chọn số sao giúp Bloomie nhé.',
            'rating.between' => 'Số sao phải từ 1 đến 5.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['comment' => trim((string) $this->input('comment')) ?: null]);
    }

    /**
     * Form nằm cuối trang chi tiết: lỗi thì quay lại đúng khung đánh giá thay vì đầu trang.
     */
    protected function getRedirectUrl(): string
    {
        return url()->previous().'#review-form';
    }
}
