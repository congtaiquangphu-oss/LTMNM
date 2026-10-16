<?php

namespace App\Http\Requests\Client;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Form liên hệ. Chống spam 2 lớp: route giới hạn 5 lần gửi/phút (throttle) và ô bẫy "website". · [TV2]
 */
class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'phone' => ['nullable', 'regex:/^0[2-9]\d{8}$/'],
            'message' => ['required', 'string', 'min:10', 'max:2000'],
            // Ô "website" bị CSS ẩn khỏi người dùng thật; robot tự điền mọi ô nên sẽ bị chặn ở đây
            'website' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'website.prohibited' => 'Không gửi được tin nhắn, bạn thử lại giúp Bloomie nhé.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'email' => Str::lower(trim((string) $this->input('email'))),
            'phone' => preg_replace('/\D/', '', (string) $this->input('phone')) ?: null,
            'message' => trim((string) $this->input('message')),
        ]);
    }
}
