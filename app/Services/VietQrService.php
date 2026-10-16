<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;

/**
 * Mã QR chuyển khoản chuẩn VietQR (NAPAS) cho đơn chọn "Chuyển khoản ngân hàng". · [TV3]
 *
 * VÌ SAO dùng ảnh của img.vietqr.io: không phải cài thư viện sinh QR, không cần npm; mọi app ngân hàng Việt Nam
 * quét được. Link ảnh chỉ chứa thông tin nhận tiền vốn công khai (ngân hàng, số tài khoản), không có dữ liệu bí mật.
 * Thông tin ngân hàng lấy từ .env qua config/shop.php (SHOP_BANK_ID, SHOP_BANK_ACCOUNT, SHOP_BANK_NAME).
 */
class VietQrService
{
    private const IMAGE_BASE_URL = 'https://img.vietqr.io/image';

    /**
     * Link ảnh QR đã điền sẵn số tiền và nội dung chuyển khoản, khách chỉ việc quét và xác nhận.
     * VD https://img.vietqr.io/image/MB-0000000000-compact2.png?amount=579000&addInfo=BL261015K7Q2M&accountName=...
     */
    public function imageUrl(Order $order): string
    {
        $bank = $this->bankInfo();

        $query = http_build_query([
            'amount' => $order->total,
            'addInfo' => $this->transferContent($order),
            'accountName' => $bank['name'],
        ], '', '&', PHP_QUERY_RFC3986);

        return sprintf(
            '%s/%s-%s-%s.png?%s',
            self::IMAGE_BASE_URL,
            rawurlencode($bank['id']),
            rawurlencode($bank['account']),
            config('shop.bank.qr_template'),
            $query,
        );
    }

    /**
     * Chỉ hiện QR khi đơn chọn chuyển khoản, chưa được admin xác nhận đã nhận tiền, và đơn chưa hủy hay hoàn thành.
     */
    public function isNeededFor(Order $order): bool
    {
        return $order->payment_method === PaymentMethod::BankTransfer
            && ! $order->is_paid
            && ! in_array($order->status, [OrderStatus::Cancelled, OrderStatus::Completed], true);
    }

    /**
     * Nội dung chuyển khoản chính là mã đơn: admin đối chiếu sao kê ngân hàng với đơn hàng nhanh và không nhầm.
     */
    public function transferContent(Order $order): string
    {
        return $order->code;
    }

    /**
     * @return array{id: string, account: string, name: string}
     */
    public function bankInfo(): array
    {
        return [
            'id' => (string) config('shop.bank.id'),
            'account' => (string) config('shop.bank.account'),
            'name' => (string) config('shop.bank.name'),
        ];
    }
}
