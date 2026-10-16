<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReviewSeeder extends Seeder
{
    /**
     * Nhận xét mẫu theo số sao.
     *
     * @var array<int, list<string>>
     */
    private const COMMENTS = [
        5 => [
            'Vải mềm, mặc rất mát, form chuẩn như hình. Sẽ ủng hộ shop dài dài!',
            'Màu ngoài đời còn xinh hơn trong ảnh, đóng gói cực kỳ cẩn thận.',
            'Mình cao 1m58 nặng 48kg mặc size S vừa in. Rất đáng tiền.',
            'Giao hàng nhanh, có thiệp cảm ơn dễ thương. Đường may chắc chắn.',
            'Mặc đi làm được đồng nghiệp khen quá trời, sẽ mua thêm màu khác.',
            'Đúng phong cách mình thích, nhẹ nhàng mà vẫn nổi bật.',
        ],
        4 => [
            'Sản phẩm đẹp, chỉ hơi nhăn khi mới lấy ra, ủi xong là ổn.',
            'Form đẹp nhưng size M hơi rộng so với mình, các bạn nên lấy lùi một size.',
            'Chất lượng ổn trong tầm giá, màu đậm hơn ảnh một chút.',
            'Shop tư vấn nhiệt tình, giao chậm một ngày nhưng hàng đẹp.',
        ],
        3 => [
            'Vải hơi mỏng so với mong đợi, nhưng mặc mùa hè thì mát.',
            'Màu không giống ảnh lắm, may mà shop hỗ trợ đổi nhanh.',
        ],
    ];

    /**
     * Bình luận spam, được tạo ở trạng thái ẩn để demo chức năng ẩn/hiện đánh giá của admin.
     */
    private const SPAM_COMMENTS = [
        'Inbox mình để nhận mã giảm 90% nha, link ở trang cá nhân!!!',
        'Chuyên sỉ quần áo giá xưởng, liên hệ Zalo để lấy bảng giá.',
    ];

    /**
     * Đánh giá thứ 3 và thứ 11 là spam: cố định để lần seed nào cũng có dữ liệu demo.
     */
    private const SPAM_POSITIONS = [3, 11];

    public function run(): void
    {
        $demoCustomer = User::where('email', 'khach@bloomie.test')->firstOrFail();

        // Quy tắc nghiệp vụ: chỉ khách có đơn HOÀN THÀNH chứa sản phẩm mới được đánh giá sản phẩm đó
        $completedOrders = Order::completed()->with('items.variant')->oldest()->get();

        // Chừa lại đơn hoàn thành mới nhất của khách demo: lúc demo vẫn còn sản phẩm để viết đánh giá
        $reservedOrderId = $completedOrders->where('user_id', $demoCustomer->id)->last()?->id;

        $reviewedPairs = [];
        $reviewCount = 0;

        foreach ($completedOrders as $order) {
            if ($order->id === $reservedOrderId) {
                continue;
            }

            foreach ($order->items as $item) {
                $productId = $item->variant?->product_id;
                $pairKey = $order->user_id.'-'.$productId;

                // Mỗi khách chỉ 1 đánh giá cho 1 sản phẩm (khớp ràng buộc unique của bảng reviews);
                // khoảng 60% khách viết đánh giá sau khi nhận hàng
                if ($productId === null || isset($reviewedPairs[$pairKey]) || ! fake()->boolean(60)) {
                    continue;
                }

                $reviewedPairs[$pairKey] = true;
                $reviewCount++;

                $isSpam = in_array($reviewCount, self::SPAM_POSITIONS, true);
                $rating = $isSpam ? 5 : fake()->randomElement([5, 5, 5, 4, 4, 3]);
                $reviewedAt = $order->updated_at->copy()->addDays(fake()->numberBetween(1, 6));

                if ($reviewedAt->isFuture()) {
                    $reviewedAt = now();
                }

                Review::factory()->create([
                    'user_id' => $order->user_id,
                    'product_id' => $productId,
                    'rating' => $rating,
                    'comment' => $isSpam
                        ? fake()->randomElement(self::SPAM_COMMENTS)
                        : fake()->randomElement(self::COMMENTS[$rating]),
                    'is_visible' => ! $isSpam,
                    'created_at' => $reviewedAt,
                    'updated_at' => $reviewedAt,
                ]);
            }
        }

        $this->command?->info("Đã tạo {$reviewCount} đánh giá, trong đó ".count(self::SPAM_POSITIONS).' đánh giá spam đang bị ẩn.');
    }
}
