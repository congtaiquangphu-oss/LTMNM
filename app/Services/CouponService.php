<?php

namespace App\Services;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Validation\ValidationException;

/**
 * Kiểm tra mã giảm giá và tính số tiền được giảm. · [TV3]
 *
 * VÌ SAO gom vào một Service: cùng một bộ quy tắc được dùng ở 2 thời điểm. Lúc khách bấm "Áp dụng"
 * (CartService, báo lỗi ngay cho khách) và lúc bấm "Đặt hàng" (OrderService, kiểm tra lại lần cuối
 * trong transaction, vì từ lúc áp mã tới lúc đặt hàng mã có thể đã hết lượt hoặc hết hạn).
 */
class CouponService
{
    /**
     * Tên trường nhận lỗi, trùng với tên ô nhập mã nên lỗi hiện đúng dưới ô đó.
     */
    public const ERROR_KEY = 'coupon_code';

    /**
     * Mã trong CSDL viết hoa; khách gõ " bloomie10 " vẫn tìm được.
     */
    public function normalizeCode(string $code): string
    {
        return mb_strtoupper(trim($code));
    }

    /**
     * Tìm mã theo chữ khách nhập và kiểm tra mã dùng được cho tạm tính $subtotal.
     *
     * @throws ValidationException
     */
    public function findUsable(string $code, int $subtotal): Coupon
    {
        $coupon = Coupon::query()->where('code', $this->normalizeCode($code))->first();

        return $this->ensureUsable($coupon, $subtotal);
    }

    /**
     * Trả về chính mã đó nếu dùng được, ngược lại ném lỗi kèm lý do tiếng Việt.
     *
     * @throws ValidationException
     */
    public function ensureUsable(?Coupon $coupon, int $subtotal): Coupon
    {
        $problem = $this->problemWith($coupon, $subtotal);

        if ($coupon === null || $problem !== null) {
            throw ValidationException::withMessages([self::ERROR_KEY => $problem]);
        }

        return $coupon;
    }

    /**
     * Lý do mã KHÔNG dùng được, null nếu dùng được.
     * Thứ tự kiểm tra: có tồn tại, còn bật, đã tới ngày bắt đầu, chưa hết hạn, còn lượt, đủ giá trị đơn tối thiểu.
     */
    public function problemWith(?Coupon $coupon, int $subtotal): ?string
    {
        if ($coupon === null) {
            return 'Mã giảm giá không tồn tại.';
        }

        if (! $coupon->is_active) {
            return 'Mã giảm giá này đã ngừng áp dụng.';
        }

        if ($coupon->starts_at?->isFuture()) {
            return 'Mã giảm giá chưa tới ngày áp dụng, bắt đầu từ '.$coupon->starts_at->format('d/m/Y').'.';
        }

        if ($coupon->expires_at?->isPast()) {
            return 'Mã giảm giá đã hết hạn từ ngày '.$coupon->expires_at->format('d/m/Y').'.';
        }

        if (! $coupon->hasUsesLeft()) {
            return 'Mã giảm giá đã hết lượt sử dụng.';
        }

        if ($subtotal < $coupon->min_order) {
            return 'Đơn hàng cần tối thiểu '.format_vnd($coupon->min_order).' để dùng mã này, bạn mua thêm '
                .format_vnd($coupon->min_order - $subtotal).' nhé.';
        }

        return null;
    }

    public function discountFor(Coupon $coupon, int $subtotal): int
    {
        return $coupon->calculateDiscount($subtotal);
    }

    /**
     * Mô tả ngắn hiện cạnh mã đã áp dụng, VD "Giảm 10%, tối đa 100.000₫, đơn từ 300.000₫".
     */
    public function describe(Coupon $coupon): string
    {
        $parts = [$coupon->type === CouponType::Percent
            ? "Giảm {$coupon->value}%"
            : 'Giảm '.format_vnd($coupon->value)];

        if ($coupon->type === CouponType::Percent && $coupon->max_discount !== null) {
            $parts[] = 'tối đa '.format_vnd($coupon->max_discount);
        }

        if ($coupon->min_order > 0) {
            $parts[] = 'đơn từ '.format_vnd($coupon->min_order);
        }

        return implode(', ', $parts);
    }
}
