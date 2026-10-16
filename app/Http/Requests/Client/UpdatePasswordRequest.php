<?php

namespace App\Http\Requests\Client;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

/**
 * Đổi mật khẩu, bắt buộc nhập đúng mật khẩu cũ. · [TV1]
 */
class UpdatePasswordRequest extends FormRequest
{
    /**
     * Lỗi của form này nằm trong "túi lỗi" riêng tên updatePassword, để không lẫn với lỗi
     * của form hồ sơ cùng trang. Trong Blade đọc bằng $errors->updatePassword.
     */
    protected $errorBag = 'updatePassword';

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
            // Rule có sẵn của Laravel: so mật khẩu nhập vào với mật khẩu của user đang đăng nhập
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'confirmed', Password::min(8), 'different:current_password'],
        ];
    }
}
