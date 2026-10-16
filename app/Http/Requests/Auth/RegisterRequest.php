<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Form đăng ký tài khoản khách hàng. · [TV1]
 */
class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Chỉ các trường có trong rules() mới xuất hiện trong $request->validated(),
     * nên dù form bị sửa để gửi thêm role=admin thì giá trị đó cũng bị loại bỏ.
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            // Di động hoặc cố định Việt Nam: 10 chữ số, bắt đầu bằng 0
            'phone' => ['nullable', 'regex:/^0[2-9]\d{8}$/'],
            // confirmed: phải khớp với ô password_confirmation
            'password' => ['required', 'string', 'confirmed', Password::min(8)],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => Str::lower(trim((string) $this->input('email'))),
            'phone' => preg_replace('/\D/', '', (string) $this->input('phone')) ?: null,
        ]);
    }
}
