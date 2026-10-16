<?php

namespace Tests\Feature\Http\Controllers\Client;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Viết, sửa đánh giá và khung đánh giá ở trang chi tiết sản phẩm. · [TV3]
 * Ma trận quyền đầy đủ nằm ở Tests\Feature\Policies\ReviewPolicyTest; ở đây chỉ kiểm tra route có gọi policy.
 */
class ReviewControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customer_who_received_product_creates_review(): void
    {
        [$customer, $product] = $this->completedPurchase();

        $response = $this->actingAs($customer)->post(route('reviews.store', $product), [
            'rating' => 5,
            'comment' => '  Vải mát, mặc rất xinh.  ',
        ]);

        $response->assertRedirect(route('products.show', $product).'#reviews')
            ->assertSessionHas('success', 'Cảm ơn bạn đã đánh giá! Chia sẻ của bạn giúp các cô gái khác chọn đồ dễ hơn.');
        $this->assertDatabaseHas('reviews', [
            'user_id' => $customer->id,
            'product_id' => $product->id,
            'rating' => 5,
            'comment' => 'Vải mát, mặc rất xinh.',
        ]);
    }

    public function test_customer_without_completed_order_gets_403(): void
    {
        $product = Product::factory()->create();

        $response = $this->actingAs(User::factory()->create())->post(route('reviews.store', $product), ['rating' => 5]);

        $response->assertForbidden();
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_rejects_review_without_rating_and_returns_to_form(): void
    {
        [$customer, $product] = $this->completedPurchase();

        $response = $this->actingAs($customer)
            ->from(route('products.show', $product))
            ->post(route('reviews.store', $product), ['comment' => 'Đẹp']);

        $response->assertRedirect(route('products.show', $product).'#review-form')
            ->assertSessionHasErrors(['rating' => 'Bạn chọn số sao giúp Bloomie nhé.']);
        $this->assertDatabaseCount('reviews', 0);
    }

    public function test_owner_updates_review(): void
    {
        $review = Review::factory()->create(['rating' => 3, 'comment' => 'Tạm được']);

        $response = $this->actingAs($review->user)->put(route('reviews.update', $review), [
            'rating' => 5,
            'comment' => 'Mặc lần hai thấy đẹp hơn.',
        ]);

        $response->assertRedirect(route('products.show', $review->product).'#reviews');
        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'rating' => 5, 'comment' => 'Mặc lần hai thấy đẹp hơn.']);
    }

    public function test_other_customer_cannot_update_review(): void
    {
        $review = Review::factory()->create(['rating' => 3, 'comment' => 'Tạm được']);

        $response = $this->actingAs(User::factory()->create())->put(route('reviews.update', $review), ['rating' => 1]);

        $response->assertForbidden();
        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'rating' => 3, 'comment' => 'Tạm được']);
    }

    public function test_product_page_shows_review_form_to_customer_who_received_product(): void
    {
        [$customer, $product] = $this->completedPurchase();

        $response = $this->actingAs($customer)->get(route('products.show', $product));

        $response->assertOk()->assertSee(route('reviews.store', $product));
    }

    public function test_product_page_asks_guest_to_log_in_before_reviewing(): void
    {
        [, $product] = $this->completedPurchase();

        $response = $this->get(route('products.show', $product));

        $response->assertOk()->assertSee('Đăng nhập để viết đánh giá');
    }

    /**
     * Khách có đơn hoàn thành chứa một biến thể của sản phẩm (sản phẩm có ảnh để trang chi tiết hiển thị đầy đủ).
     *
     * @return array{0: User, 1: Product}
     */
    private function completedPurchase(): array
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create();
        ProductImage::factory()->for($product)->create();
        $variant = ProductVariant::factory()->for($product)->create();
        $order = Order::factory()->for($customer)->completed()->create();
        OrderItem::factory()->for($order)->forVariant($variant)->create();

        return [$customer, $product];
    }
}
