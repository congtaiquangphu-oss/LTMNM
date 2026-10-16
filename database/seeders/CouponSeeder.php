<?php

namespace Database\Seeders;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    /**
     * 3 mã giảm giá mẫu, hiệu lực từ 7 tháng trước (bao trùm các đơn hàng mẫu) tới 3 tháng sau.
     * used_count được OrderSeeder tính lại theo số đơn thực tế có dùng mã.
     */
    public function run(): void
    {
        $startsAt = now()->subMonths(7)->startOfMonth();
        $expiresAt = now()->addMonths(3)->endOfMonth();

        // Giảm 10%, tối đa 100.000₫, cho đơn từ 300.000₫
        Coupon::create([
            'code' => 'BLOOMIE10',
            'type' => CouponType::Percent,
            'value' => 10,
            'max_discount' => 100000,
            'min_order' => 300000,
            'max_uses' => 200,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'is_active' => true,
        ]);

        // Giảm đúng bằng phí giao hàng, cho đơn từ 199.000₫
        Coupon::create([
            'code' => 'FREESHIP',
            'type' => CouponType::Fixed,
            'value' => config('shop.shipping_fee'),
            'max_discount' => null,
            'min_order' => 199000,
            'max_uses' => 300,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'is_active' => true,
        ]);

        // Giảm 50.000₫ cho đơn từ 599.000₫, chỉ 50 lượt
        Coupon::create([
            'code' => 'SUMMER50K',
            'type' => CouponType::Fixed,
            'value' => 50000,
            'max_discount' => null,
            'min_order' => 599000,
            'max_uses' => 50,
            'starts_at' => $startsAt,
            'expires_at' => $expiresAt,
            'is_active' => true,
        ]);
    }
}
