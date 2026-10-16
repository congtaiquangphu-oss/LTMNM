<?php

namespace App\Models;

use App\Enums\CouponType;
use Database\Factories\CouponFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Coupon extends Model
{
    /** @use HasFactory<CouponFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * Không có used_count: số lượt đã dùng chỉ được tăng bởi OrderService khi đặt hàng
     * (bằng increment() trong transaction), không cho admin hay form nào gán thẳng.
     *
     * @var list<string>
     */
    protected $fillable = [
        'code',
        'type',
        'value',
        'max_discount',
        'min_order',
        'max_uses',
        'starts_at',
        'expires_at',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => CouponType::class,
            'value' => 'integer',
            'max_discount' => 'integer',
            'min_order' => 'integer',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Số tiền được giảm cho một tạm tính.
     *
     * Hàm này chỉ TÍNH TOÁN. Việc kiểm tra mã còn hạn, còn lượt, đủ đơn tối thiểu...
     * nằm ở CouponService (Giai đoạn 4) để gom mọi thông báo lỗi tiếng Việt về một chỗ.
     */
    public function calculateDiscount(int $subtotal): int
    {
        $discount = match ($this->type) {
            CouponType::Percent => intdiv($subtotal * $this->value, 100),
            CouponType::Fixed => $this->value,
        };

        if ($this->type === CouponType::Percent && $this->max_discount !== null) {
            $discount = min($discount, $this->max_discount);
        }

        // Không bao giờ giảm nhiều hơn tiền hàng, tránh tổng tiền bị âm
        return max(0, min($discount, $subtotal));
    }

    public function hasUsesLeft(): bool
    {
        return $this->max_uses === null || $this->used_count < $this->max_uses;
    }
}
