<?php

namespace App\Http\Requests\Client;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Sửa hồ sơ cá nhân. · [TV1]
 */
class UpdateProfileRequest extends FormRequest
{
    /**
     * Route đã có middleware auth nên ai tới được đây cũng đang sửa hồ sơ của chính mình.
     */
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
            'name' => ['required', 'string', 'max:100'],
            // ignore(): email trùng với CHÍNH tài khoản này thì vẫn hợp lệ
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user()->id)],
            'phone' => ['nullable', 'regex:/^0[2-9]\d{8}$/'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => Str::lower(trim((string) $this->input('email'))),
            'phone' => preg_replace('/\D/', '', (string) $this->input('phone')) ?: null,
            'address' => trim((string) $this->input('address')) ?: null,
        ]);
    }
}
