<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Trạng thái đơn hàng, giá trị (value) chính là chuỗi lưu trong cột orders.status.
 *
 * VÌ SAO dùng enum thay vì viết chuỗi 'pending', 'shipping'... rải rác khắp code:
 * gõ sai tên case thì PHP báo lỗi ngay, IDE gợi ý được, và mọi quy tắc của trạng thái
 * (nhãn, màu badge, luồng chuyển) nằm tập trung tại một chỗ.
 */
enum OrderStatus: string
{
    use HasOptions;

    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Shipping = 'shipping';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Chờ xác nhận',
            self::Confirmed => 'Đã xác nhận',
            self::Shipping => 'Đang giao',
            self::Completed => 'Hoàn thành',
            self::Cancelled => 'Đã hủy',
        };
    }

    /**
     * Class CSS của badge trạng thái; màu được định nghĩa trong app.css và admin.css.
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Pending => 'status-pending',
            self::Confirmed => 'status-confirmed',
            self::Shipping => 'status-shipping',
            self::Completed => 'status-completed',
            self::Cancelled => 'status-cancelled',
        };
    }

    /**
     * Icon (Bootstrap Icons) dùng cho timeline đơn hàng.
     */
    public function icon(): string
    {
        return match ($this) {
            self::Pending => 'bi-hourglass-split',
            self::Confirmed => 'bi-clipboard-check',
            self::Shipping => 'bi-truck',
            self::Completed => 'bi-bag-check',
            self::Cancelled => 'bi-x-circle',
        };
    }

    /**
     * Các trạng thái được phép chuyển tới từ trạng thái hiện tại.
     *
     * Luồng chuẩn: pending → confirmed → shipping → completed.
     * Chỉ hủy được khi hàng chưa rời kho (pending, confirmed).
     * completed và cancelled là trạng thái cuối, không đi tiếp được nữa.
     *
     * @return list<self>
     */
    public function nextStatuses(): array
    {
        return match ($this) {
            self::Pending => [self::Confirmed, self::Cancelled],
            self::Confirmed => [self::Shipping, self::Cancelled],
            self::Shipping => [self::Completed],
            self::Completed, self::Cancelled => [],
        };
    }

    /**
     * Kiểm tra luồng ở phía SERVER. Admin\OrderController gọi hàm này trước khi lưu,
     * nên dù ai đó sửa HTML để gửi trạng thái sai luồng thì vẫn bị chặn,
     * không chỉ dựa vào việc ẩn nút trên giao diện.
     */
    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->nextStatuses(), true);
    }

    /**
     * Khách hàng chỉ tự hủy được đơn khi đơn còn chờ xác nhận (dùng trong OrderPolicy).
     */
    public function isCancellableByCustomer(): bool
    {
        return $this === self::Pending;
    }

    /**
     * Các bước của luồng chuẩn theo thứ tự, dùng để vẽ timeline ở trang chi tiết đơn.
     *
     * @return list<self>
     */
    public static function flow(): array
    {
        return [self::Pending, self::Confirmed, self::Shipping, self::Completed];
    }
}
