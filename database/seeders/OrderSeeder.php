<?php

namespace Database\Seeders;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    private const CANCEL_REASONS = [
        'Đổi ý, không muốn mua nữa',
        'Muốn đổi sang size khác',
        'Đặt nhầm địa chỉ nhận hàng',
        'Tìm được sản phẩm phù hợp hơn',
        'Thời gian giao hàng không phù hợp',
    ];

    private const NOTES = [
        'Giao giờ hành chính giúp mình nhé',
        'Gọi trước khi giao 15 phút',
        'Gói quà giúp mình, cảm ơn shop!',
        'Gửi bảo vệ tòa nhà nếu mình không nghe máy',
    ];

    /**
     * Đơn cũ mỗi tháng: key = số tháng trước tháng hiện tại, value = [số đơn hoàn thành, số đơn bị hủy].
     * Số đơn hoàn thành tăng dần để biểu đồ doanh thu 6 tháng có xu hướng đi lên;
     * mỗi tháng đúng 1 đơn hủy để tỉ lệ hủy ổn định (không để ngẫu nhiên làm biểu đồ "gãy").
     *
     * @var array<int, array{0: int, 1: int}>
     */
    private const PAST_ORDERS_PER_MONTH = [5 => [3, 1], 4 => [4, 1], 3 => [5, 1], 2 => [5, 1], 1 => [6, 1], 0 => [7, 1]];

    /**
     * @var Collection<int, ProductVariant>
     */
    private Collection $variants;

    /**
     * @var Collection<int, Coupon>
     */
    private Collection $coupons;

    public function run(): void
    {
        // Nạp sẵn mọi biến thể KÈM sản phẩm (eager loading): vòng lặp tạo gần 50 đơn
        // chỉ đọc dữ liệu trong bộ nhớ, không phát sinh hàng trăm truy vấn N+1
        $this->variants = ProductVariant::with('product')->get();
        $this->coupons = Coupon::all();

        $demoCustomer = User::where('email', 'khach@bloomie.test')->firstOrFail();
        $otherCustomers = User::customers()->whereKeyNot($demoCustomer->id)->get()->all();

        // 1) Tài khoản demo có đủ trạng thái để trình diễn: hủy đơn chờ xác nhận,
        //    xem timeline đơn đang giao, viết đánh giá cho đơn đã hoàn thành
        $this->createOrder($demoCustomer, now()->subHours(20), OrderStatus::Pending, PaymentMethod::Cod);
        $this->createOrder($demoCustomer, now()->subDays(3), OrderStatus::Shipping, PaymentMethod::BankTransfer);
        $this->createOrder($demoCustomer, now()->subDays(25), OrderStatus::Completed);
        $this->createOrder($demoCustomer, now()->subDays(50), OrderStatus::Cancelled);
        $this->createOrder($demoCustomer, now()->subDays(75), OrderStatus::Completed);

        // 2) Đơn trong 5 ngày gần đây, chưa hoàn tất: để trang quản trị có việc cần xử lý
        $recentOrders = [
            [2, OrderStatus::Pending], [10, OrderStatus::Pending], [30, OrderStatus::Pending],
            [26, OrderStatus::Confirmed], [40, OrderStatus::Confirmed],
            [60, OrderStatus::Shipping], [84, OrderStatus::Shipping], [110, OrderStatus::Shipping],
        ];

        foreach ($recentOrders as [$hoursAgo, $status]) {
            $this->createOrder(fake()->randomElement($otherCustomers), now()->subHours($hoursAgo), $status);
        }

        // 3) Đơn cũ trải đều 6 tháng gần nhất
        foreach (self::PAST_ORDERS_PER_MONTH as $monthsAgo => [$completedCount, $cancelledCount]) {
            $month = now()->subMonthsNoOverflow($monthsAgo);
            $from = $month->copy()->startOfMonth();
            // Không lấn vào 6 ngày gần nhất, khoảng đó đã dành cho đơn đang xử lý ở bước 2
            $to = $month->copy()->endOfMonth()->min(now()->subDays(6));

            if ($to->lte($from)) {
                $from = $to->copy()->subDays(5);
            }

            $statuses = [
                ...array_fill(0, $completedCount, OrderStatus::Completed),
                ...array_fill(0, $cancelledCount, OrderStatus::Cancelled),
            ];

            foreach ($statuses as $status) {
                // Rút 1 tỉ lệ 0..1 rồi nhân với độ dài khoảng thời gian (không dùng dateTimeBetween):
                // khoảng thời gian thay đổi theo ngày chạy lệnh, nhưng thứ tự các đơn thì luôn giữ nguyên
                $placedAt = $from->copy()->addSeconds((int) (fake()->randomFloat(6, 0, 1) * $from->diffInSeconds($to)));

                $this->createOrder(fake()->randomElement($otherCustomers), $placedAt, $status);
            }
        }

        // Số lượt đã dùng của mỗi mã = số đơn KHÔNG bị hủy có áp mã đó
        foreach ($this->coupons as $coupon) {
            $coupon->used_count = $coupon->orders()->where('status', '!=', OrderStatus::Cancelled)->count();
            $coupon->save();
        }

        $this->command?->info('Đã tạo '.Order::count().' đơn hàng mẫu.');
    }

    private function createOrder(
        User $customer,
        CarbonInterface $placedAt,
        OrderStatus $status,
        ?PaymentMethod $paymentMethod = null,
    ): void {
        $paymentMethod ??= fake()->boolean(65) ? PaymentMethod::Cod : PaymentMethod::BankTransfer;
        $lines = $this->pickOrderLines($placedAt);
        $subtotal = array_sum(array_map(fn (array $line): int => $line['price'] * $line['quantity'], $lines));

        // Khoảng 30% đơn có dùng mã giảm giá, và chỉ chọn mã mà đơn đủ giá trị tối thiểu
        $eligibleCoupons = $this->coupons->filter(fn (Coupon $coupon): bool => $subtotal >= $coupon->min_order);
        $coupon = $eligibleCoupons->isNotEmpty() && fake()->boolean(30)
            ? fake()->randomElement($eligibleCoupons->all())
            : null;
        $discount = $coupon?->calculateDiscount($subtotal) ?? 0;

        // Cùng quy tắc với OrderService: miễn phí giao hàng khi tiền hàng sau giảm từ 499.000₫
        $shippingFee = ($subtotal - $discount) >= config('shop.free_ship_threshold') ? 0 : config('shop.shipping_fee');

        // Lần cập nhật cuối: đơn hoàn thành sau 2–5 ngày, các trạng thái khác sau vài giờ
        $lastUpdatedAt = match ($status) {
            OrderStatus::Pending => $placedAt,
            OrderStatus::Completed => $placedAt->copy()->addDays(fake()->numberBetween(2, 5)),
            default => $placedAt->copy()->addHours(fake()->numberBetween(1, 20)),
        };

        if ($lastUpdatedAt->isFuture()) {
            $lastUpdatedAt = now();
        }

        $order = Order::forceCreate([
            'user_id' => $customer->id,
            'code' => Order::generateCode($placedAt),
            'receiver_name' => $customer->name,
            'phone' => $customer->phone,
            'address' => $customer->address,
            'note' => fake()->boolean(25) ? fake()->randomElement(self::NOTES) : null,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping_fee' => $shippingFee,
            'total' => $subtotal - $discount + $shippingFee,
            'coupon_id' => $coupon?->id,
            'payment_method' => $paymentMethod,
            // Chuyển khoản thì admin xác nhận đã nhận tiền trước khi giao; COD thu tiền lúc giao xong
            'is_paid' => match ($status) {
                OrderStatus::Completed => true,
                OrderStatus::Confirmed, OrderStatus::Shipping => $paymentMethod === PaymentMethod::BankTransfer,
                default => false,
            },
            'status' => $status,
            'cancelled_reason' => $status === OrderStatus::Cancelled ? fake()->randomElement(self::CANCEL_REASONS) : null,
            'created_at' => $placedAt,
            'updated_at' => $lastUpdatedAt,
        ]);

        $order->items()->createMany($lines);
    }

    /**
     * Chọn 1–3 biến thể khác nhau trong các sản phẩm ĐÃ được đăng bán trước lúc đặt đơn.
     * Sản phẩm nổi bật có trọng số gấp 3 để mục "Bán chạy nhất" có số liệu rõ ràng.
     *
     * @return list<array{product_variant_id: int, product_name: string, size: string, color: string, thumbnail: string|null, price: int, quantity: int}>
     */
    private function pickOrderLines(CarbonInterface $placedAt): array
    {
        $weightedPool = [];

        foreach ($this->variants as $variant) {
            if ($variant->product->created_at->gt($placedAt)) {
                continue;
            }

            $weight = $variant->product->is_featured ? 3 : 1;

            for ($i = 0; $i < $weight; $i++) {
                $weightedPool[] = $variant;
            }
        }

        $lineCount = fake()->randomElement([1, 1, 2, 2, 2, 3]);
        $lines = [];

        while (count($lines) < $lineCount) {
            /** @var ProductVariant $variant */
            $variant = fake()->randomElement($weightedPool);

            // Dùng id làm key để không chọn trùng một biến thể trong cùng đơn
            $lines[$variant->id] = [
                'product_variant_id' => $variant->id,
                // Snapshot: chép tên, size, màu, ảnh, giá tại thời điểm đặt hàng
                'product_name' => $variant->product->name,
                'size' => $variant->size,
                'color' => $variant->color,
                'thumbnail' => $variant->product->thumbnail,
                'price' => $variant->product->final_price,
                'quantity' => fake()->randomElement([1, 1, 1, 2]),
            ];
        }

        return array_values($lines);
    }
}
