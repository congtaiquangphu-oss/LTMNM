<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    /**
     * Không có status, is_paid, cancelled_reason: các cột trạng thái chỉ được đổi bởi code
     * nghiệp vụ (OrderService, Admin\OrderController) bằng cách gán trực tiếp sau khi đã
     * kiểm tra luồng, không bao giờ lấy thẳng từ dữ liệu form.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'code',
        'receiver_name',
        'phone',
        'address',
        'note',
        'subtotal',
        'discount',
        'shipping_fee',
        'total',
        'coupon_id',
        'payment_method',
    ];

    /**
     * Giống giá trị mặc định trong migration, để đơn vừa create() (chưa đọc lại từ CSDL)
     * cũng có ngay $order->status = Pending thay vì null.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
        'is_paid' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'subtotal' => 'integer',
            'discount' => 'integer',
            'shipping_fee' => 'integer',
            'total' => 'integer',
            'payment_method' => PaymentMethod::class,
            'is_paid' => 'boolean',
            'status' => OrderStatus::class,
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    /**
     * Đơn hoàn thành, nguồn duy nhất để tính doanh thu: Order::completed()->sum('total').
     */
    public function scopeCompleted(Builder $query): void
    {
        $query->where('status', OrderStatus::Completed);
    }

    /**
     * Sinh mã đơn dạng BL + yymmdd + 5 ký tự ngẫu nhiên, VD BL261014K7Q2M.
     *
     * Bảng ký tự bỏ O, 0, I, 1 để khách đọc mã qua điện thoại không bị nhầm.
     * Dùng mã này (thay vì id 1, 2, 3...) trên URL để người khác không đoán được số đơn.
     */
    public static function generateCode(?CarbonInterface $date = null): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $prefix = 'BL'.($date ?? now())->format('ymd');

        do {
            $suffix = '';

            for ($i = 0; $i < 5; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }

            $code = $prefix.$suffix;
        } while (static::query()->where('code', $code)->exists());

        return $code;
    }
}
