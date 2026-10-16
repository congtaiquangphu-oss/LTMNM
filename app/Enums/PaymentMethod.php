<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

/**
 * Phương thức thanh toán, lưu trong cột orders.payment_method.
 */
enum PaymentMethod: string
{
    use HasOptions;

    case Cod = 'cod';
    case BankTransfer = 'bank_transfer';

    public function label(): string
    {
        return match ($this) {
            self::Cod => 'Thanh toán khi nhận hàng (COD)',
            self::BankTransfer => 'Chuyển khoản ngân hàng (VietQR)',
        };
    }

    /**
     * Nhãn ngắn cho bảng danh sách đơn ở trang quản trị.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::Cod => 'COD',
            self::BankTransfer => 'Chuyển khoản',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Cod => 'bi-cash-coin',
            self::BankTransfer => 'bi-qr-code',
        };
    }

    /**
     * Câu giải thích dưới mỗi lựa chọn ở trang thanh toán. · GĐ4 · TV3
     */
    public function description(): string
    {
        return match ($this) {
            self::Cod => 'Kiểm tra hàng rồi trả tiền mặt cho shipper.',
            self::BankTransfer => 'Quét mã VietQR ở bước sau, số tiền và nội dung chuyển khoản đã điền sẵn.',
        };
    }
}
