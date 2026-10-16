<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Loại mã giảm giá, lưu trong cột coupons.type.
 */
enum CouponType: string
{
    use HasOptions;

    case Percent = 'percent';
    case Fixed = 'fixed';

    public function label(): string
    {
        return match ($this) {
            self::Percent => 'Giảm theo phần trăm',
            self::Fixed => 'Giảm số tiền cố định',
        };
    }
}
