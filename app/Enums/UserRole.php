<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Vai trò người dùng, lưu trong cột users.role.
 */
enum UserRole: string
{
    use HasOptions;

    case Customer = 'customer';
    case Admin = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Khách hàng',
            self::Admin => 'Quản trị viên',
        };
    }
}
