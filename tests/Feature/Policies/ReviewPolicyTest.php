<?php

namespace Tests\Feature\Policies;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use App\Policies\ReviewPolicy;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Ma trận quyền viết và sửa đánh giá. · [TV3]
 */
class ReviewPolicyTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_create_allows_customer_with_completed_order_containing_product(): void
    {
        [$customer, $product] = $this->purchase(OrderStatus::Completed);

        $response = (new ReviewPolicy)->create($customer, $product);

        $this->assertTrue($response->allowed());
    }

    /**
     * @return array<string, array{OrderStatus}>
     */
    public static function unfinishedStatuses(): array
    {
        return [
            'đơn chờ xác nhận' => [OrderStatus::Pending],
            'đơn đã xác nhận' => [OrderStatus::Confirmed],
            'đơn đang giao' => [OrderStatus::Shipping],
            'đơn đã hủy' => [OrderStatus::Cancelled],
        ];
    }

    #[DataProvider('unfinishedStatuses')]
    public function test_create_denies_customer_whose_order_is_not_completed(OrderStatus $status): void
    {
        [$customer, $product] = $this->purchase($status);

        $response = (new ReviewPolicy)->create($customer, $product);

        $this->assertTrue($response->denied());
        $this->assertSame('Chỉ khách đã nhận hàng thành công mới đánh giá được sản phẩm này.', $response->message());
    }

    public function test_create_denies_customer_who_bought_a_different_product(): void
    {
        [$customer] = $this->purchase(OrderStatus::Completed);
        $otherProduct = Product::factory()->create();

        $response = (new ReviewPolicy)->create($customer, $otherProduct);

        $this->assertTrue($response->denied());
        $this->assertSame('Chỉ khách đã nhận hàng thành công mới đánh giá được sản phẩm này.', $response->message());
    }

    public function test_create_denies_second_review_of_same_product(): void
    {
        [$customer, $product] = $this->purchase(OrderStatus::Completed);
        Review::factory()->for($customer)->for($product)->create();

        $response = (new ReviewPolicy)->create($customer, $product);

        $this->assertTrue($response->denied());
        $this->assertSame('Bạn đã đánh giá sản phẩm này rồi, hãy sửa đánh giá cũ nhé.', $response->message());
    }

    public function test_update_allows_review_owner(): void
    {
        $review = Review::factory()->create();

        $response = (new ReviewPolicy)->update($review->user, $review);

        $this->assertTrue($response->allowed());
    }

    public function test_update_denies_other_customer(): void
    {
        $review = Review::factory()->create();

        $response = (new ReviewPolicy)->update(User::factory()->create(), $review);

        $this->assertTrue($response->denied());
        $this->assertSame('Bạn chỉ sửa được đánh giá của chính mình.', $response->message());
    }

    /**
     * Khách có một đơn ở trạng thái $status, đơn chứa một biến thể của sản phẩm trả về.
     *
     * @return array{0: User, 1: Product}
     */
    private function purchase(OrderStatus $status): array
    {
        $customer = User::factory()->create();
        $variant = ProductVariant::factory()->create();
        $order = Order::factory()->for($customer)->status($status)->create();
        OrderItem::factory()->for($order)->forVariant($variant)->create();

        return [$customer, $variant->product];
    }
}
