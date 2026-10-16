<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Form đăng nhập: kiểm tra dữ liệu, giới hạn số lần thử, xác thực. · [TV1]
 */
class LoginRequest extends FormRequest
{
    /**
     * Sai quá số lần này trong 1 phút thì bị khóa tạm.
     */
    private const MAX_ATTEMPTS = 5;

    private const DECAY_SECONDS = 60;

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
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ];
    }

    /**
     * Đối chiếu email + mật khẩu với CSDL.
     *
     * VÌ SAO dùng RateLimiter thay vì middleware throttle trên route: throttle đếm cả lần đăng nhập
     * ĐÚNG và trả trang lỗi 429; còn ở đây chỉ đếm lần SAI và báo lỗi ngay dưới ô email.
     *
     * @throws ValidationException
     */
    public function authenticate(): void
    {
        $this->ensureIsNotRateLimited();

        // Auth::attempt tự băm mật khẩu vừa nhập rồi so với chuỗi bcrypt trong CSDL
        if (! Auth::attempt($this->only('email', 'password'), $this->boolean('remember'))) {
            RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS);

            throw ValidationException::withMessages([
                'email' => __('auth.failed'),
            ]);
        }

        if (! $this->user()->is_active) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => __('auth.inactive'),
            ]);
        }

        RateLimiter::clear($this->throttleKey());
    }

    /**
     * Chuẩn hóa email trước khi kiểm tra: " Khach@Bloomie.test " → "khach@bloomie.test".
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @throws ValidationException
     */
    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        throw ValidationException::withMessages([
            'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($this->throttleKey())]),
        ]);
    }

    /**
     * Khóa đếm = email + IP: dò mật khẩu của 1 email từ 1 máy bị chặn sau 5 lần,
     * trong khi người khác dùng chung mạng (chung IP) vẫn đăng nhập bình thường.
     */
    private function throttleKey(): string
    {
        return Str::transliterate($this->string('email')->lower().'|'.$this->ip());
    }
}
