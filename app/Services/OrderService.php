<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Đặt hàng và hủy đơn. · [TV3]
 *
 * Hai thao tác này đổi CÙNG LÚC nhiều bảng (orders, order_items, product_variants.stock, coupons.used_count),
 * nên mỗi thao tác chạy trong một DB::transaction(): hoặc mọi thay đổi cùng được lưu, hoặc không thay đổi nào
 * được lưu. Không bao giờ có đơn hàng được tạo mà tồn kho chưa bị trừ, hay tồn kho bị trừ mà không có đơn.
 */
class OrderService
{
    public function __construct(
        private readonly CartService $cart,
        private readonly CouponService $coupons,
    ) {}

    /**
     * Tạo đơn từ giỏ hàng hiện tại, trừ tồn kho, tăng lượt dùng mã giảm giá, rồi xóa giỏ.
     *
     * @param  array{receiver_name: string, phone: string, address: string, note?: string|null, payment_method: string}  $shipping
     *
     * @throws ValidationException giỏ trống, sản phẩm hết hàng, mã giảm giá không còn dùng được
     */
    public function place(User $user, array $shipping): Order
    {
        $items = $this->cart->items();

        if ($items === []) {
            throw ValidationException::withMessages(['cart' => 'Giỏ hàng của bạn đang trống.']);
        }

        $couponCode = $this->cart->couponCode();

        // attempts: 3 → nếu MySQL báo deadlock, Laravel tự chạy lại cả transaction tối đa 3 lần
        $order = DB::transaction(function () use ($user, $shipping, $items, $couponCode): Order {
            // SELECT ... FOR UPDATE: khóa các dòng biến thể tới khi transaction kết thúc.
            // VÌ SAO: 2 khách cùng bấm đặt món cuối cùng thì khách sau phải CHỜ ở câu lệnh này tới khi khách trước
            // xong, rồi mới đọc được tồn kho đã bị trừ, nên không thể cùng mua 1 chiếc (race condition) làm tồn kho âm.
            // orderBy('id'): mọi giao dịch khóa các dòng theo cùng một thứ tự, tránh 2 giỏ chéo nhau khóa chờ nhau (deadlock).
            $variants = ProductVariant::query()
                ->with('product')
                ->whereKey(array_keys($items))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = $this->buildLines($items, $variants);
            $subtotal = array_sum(array_map(fn (array $line): int => $line['price'] * $line['quantity'], $lines));

            [$coupon, $discount] = $this->lockCoupon($couponCode, $subtotal);
            $shippingFee = $this->cart->shippingFeeFor($subtotal - $discount);

            // Tiền do server tự tính lại từ giá trong CSDL, không lấy con số nào trình duyệt gửi lên
            $order = $user->orders()->create([
                'code' => Order::generateCode(),
                'receiver_name' => $shipping['receiver_name'],
                'phone' => $shipping['phone'],
                'address' => $shipping['address'],
                'note' => $shipping['note'] ?? null,
                'payment_method' => $shipping['payment_method'],
                'subtotal' => $subtotal,
                'discount' => $discount,
                'shipping_fee' => $shippingFee,
                'total' => $subtotal - $discount + $shippingFee,
                'coupon_id' => $coupon?->id,
            ]);

            $order->items()->createMany($lines);

            foreach ($lines as $line) {
                // UPDATE product_variants SET stock = stock - ? WHERE id = ?
                $variants[$line['product_variant_id']]->decrement('stock', $line['quantity']);
            }

            $coupon?->increment('used_count');

            return $order;
        }, attempts: 3);

        $this->cart->clear();

        return $order;
    }

    /**
     * Hủy đơn, hoàn lại tồn kho và lượt dùng mã giảm giá.
     *
     * $byCustomer = true: khách tự hủy, chỉ được khi đơn còn "Chờ xác nhận".
     * $byCustomer = false: quản trị viên hủy (Giai đoạn 5 dùng lại), theo luồng OrderStatus::canTransitionTo().
     *
     * @throws ValidationException đơn đã qua bước được phép hủy
     */
    public function cancel(Order $order, string $reason, bool $byCustomer = false): Order
    {
        return DB::transaction(function () use ($order, $reason, $byCustomer): Order {
            // Đọc lại đơn và khóa dòng đơn: bấm "Hủy" 2 lần liên tiếp, hoặc khách hủy đúng lúc admin xác nhận,
            // thì request sau phải chờ rồi thấy trạng thái mới, không hoàn kho 2 lần
            $order = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);

            $isAllowed = $byCustomer
                ? $order->status->isCancellableByCustomer()
                : $order->status->canTransitionTo(OrderStatus::Cancelled);

            if (! $isAllowed) {
                throw ValidationException::withMessages([
                    'cancelled_reason' => $byCustomer
                        ? 'Đơn hàng đã được xác nhận nên không tự hủy được nữa. Bạn gọi hotline '.config('shop.hotline').' để Bloomie hỗ trợ nhé.'
                        : "Không thể hủy đơn đang ở trạng thái “{$order->status->label()}”.",
                ]);
            }

            $order->status = OrderStatus::Cancelled;
            $order->cancelled_reason = $reason;
            $order->save();

            foreach ($order->items as $item) {
                // Biến thể đã bị xóa (product_variant_id = null) thì không còn chỗ để hoàn kho
                if ($item->product_variant_id !== null) {
                    ProductVariant::query()->whereKey($item->product_variant_id)->increment('stock', $item->quantity);
                }
            }

            if ($order->coupon_id !== null) {
                // Trả lại lượt dùng: đơn đã hủy thì không tính là đã dùng mã
                Coupon::query()->whereKey($order->coupon_id)->where('used_count', '>', 0)->decrement('used_count');
            }

            return $order;
        });
    }

    /**
     * Quản trị viên đổi trạng thái đơn. · [TV4 bổ sung, Giai đoạn 5]
     *
     * Luồng kiểm tra ở SERVER bằng OrderStatus::canTransitionTo(): dù ai sửa HTML để gửi trạng thái sai luồng
     * (VD từ "Đang giao" quay về "Chờ xác nhận") cũng bị chặn, không chỉ dựa vào việc ẩn nút trên giao diện.
     * Chuyển sang "Đã hủy" thì đi qua cancel() để hoàn kho và trả lượt mã giảm giá.
     *
     * @throws ValidationException chuyển sai luồng
     */
    public function changeStatus(Order $order, OrderStatus $next, ?string $reason = null): Order
    {
        if ($next === OrderStatus::Cancelled) {
            return $this->cancel($order, filled($reason) ? $reason : 'Quản trị viên hủy đơn.');
        }

        return DB::transaction(function () use ($order, $next): Order {
            // Khóa dòng đơn: 2 quản trị viên cùng bấm thì người sau thấy trạng thái mới rồi mới kiểm tra luồng
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $order->status->canTransitionTo($next)) {
                throw ValidationException::withMessages([
                    'status' => "Không thể chuyển đơn từ “{$order->status->label()}” sang “{$next->label()}”.",
                ]);
            }

            $order->status = $next;

            // Đơn COD hoàn thành nghĩa là shipper đã thu tiền khi giao, nên coi như đã thanh toán
            if ($next === OrderStatus::Completed) {
                $order->is_paid = true;
            }

            $order->save();

            return $order;
        });
    }

    /**
     * Quản trị viên xác nhận đã nhận tiền (đối chiếu sao kê chuyển khoản với nội dung là mã đơn). · [TV4 bổ sung]
     *
     * @throws ValidationException đơn đã hủy hoặc đã thanh toán
     */
    public function markPaid(Order $order): Order
    {
        if ($order->status === OrderStatus::Cancelled) {
            throw ValidationException::withMessages(['is_paid' => 'Đơn đã hủy nên không đánh dấu thanh toán được.']);
        }

        if ($order->is_paid) {
            throw ValidationException::withMessages(['is_paid' => 'Đơn này đã được đánh dấu thanh toán từ trước.']);
        }

        $order->is_paid = true;
        $order->save();

        return $order;
    }

    /**
     * Kiểm tra từng dòng giỏ với tồn kho ĐANG BỊ KHÓA và chụp lại thông tin sản phẩm (snapshot) cho order_items.
     *
     * VÌ SAO lưu snapshot tên, size, màu, ảnh, giá: sau này admin đổi giá hoặc xóa sản phẩm thì hóa đơn cũ vẫn đúng.
     *
     * @param  array<int, int>  $items
     * @param  Collection<int, ProductVariant>  $variants
     * @return list<array{product_variant_id: int, product_name: string, size: string, color: string, thumbnail: string|null, price: int, quantity: int}>
     *
     * @throws ValidationException liệt kê MỌI dòng có vấn đề trong một lần để khách sửa một lượt
     */
    private function buildLines(array $items, Collection $variants): array
    {
        $lines = [];
        $problems = [];

        foreach ($items as $variantId => $quantity) {
            $variant = $variants->get($variantId);

            if ($variant === null || ! $variant->product->is_active) {
                $problems[] = 'Một sản phẩm trong giỏ đã ngừng bán.';

                continue;
            }

            if ($quantity > $variant->stock) {
                $problems[] = $variant->isOutOfStock()
                    ? "{$variant->product->name} ({$variant->label}) vừa hết hàng."
                    : "{$variant->product->name} ({$variant->label}) chỉ còn {$variant->stock} sản phẩm.";

                continue;
            }

            $lines[] = [
                'product_variant_id' => $variant->id,
                'product_name' => $variant->product->name,
                'size' => $variant->size,
                'color' => $variant->color,
                'thumbnail' => $variant->product->thumbnail,
                'price' => $variant->product->final_price,
                'quantity' => $quantity,
            ];
        }

        if ($problems !== []) {
            // Ném lỗi bên trong transaction: Laravel tự ROLLBACK và mở khóa các dòng đã khóa
            throw ValidationException::withMessages(['cart' => $problems]);
        }

        return $lines;
    }

    /**
     * Khóa dòng mã giảm giá rồi kiểm tra lại: 2 đơn cùng dùng lượt cuối cùng của mã thì đơn sau phải chờ,
     * sau đó thấy mã đã hết lượt.
     *
     * @return array{0: Coupon|null, 1: int}
     *
     * @throws ValidationException
     */
    private function lockCoupon(?string $code, int $subtotal): array
    {
        if ($code === null) {
            return [null, 0];
        }

        $coupon = $this->coupons->ensureUsable(
            Coupon::query()->where('code', $code)->lockForUpdate()->first(),
            $subtotal,
        );

        return [$coupon, $this->coupons->discountFor($coupon, $subtotal)];
    }
}
