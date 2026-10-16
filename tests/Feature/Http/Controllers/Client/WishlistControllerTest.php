<?php

namespace Tests\Feature\Http\Controllers\Client;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Sản phẩm yêu thích: API bật/tắt và trang /yeu-thich. · [TV3]
 */
class WishlistControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_toggle_returns_401(): void
    {
        $product = Product::factory()->create();

        $response = $this->postJson(route('api.wishlist.toggle', $product));

        $response->assertUnauthorized();
        $this->assertDatabaseCount('wishlists', 0);
    }

    public function test_toggle_adds_product_to_wishlist(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Áo thử nghiệm']);

        $response = $this->actingAs($customer)->postJson(route('api.wishlist.toggle', $product));

        $response->assertOk()
            ->assertJsonPath('active', true)
            ->assertJsonPath('message', 'Đã thêm Áo thử nghiệm vào danh sách yêu thích.');
        $this->assertDatabaseHas('wishlists', ['user_id' => $customer->id, 'product_id' => $product->id]);
    }

    public function test_toggle_removes_product_already_in_wishlist(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->create(['name' => 'Áo thử nghiệm']);
        $customer->wishlistProducts()->attach($product);

        $response = $this->actingAs($customer)->postJson(route('api.wishlist.toggle', $product));

        $response->assertOk()
            ->assertJsonPath('active', false)
            ->assertJsonPath('message', 'Đã bỏ Áo thử nghiệm khỏi danh sách yêu thích.');
        $this->assertDatabaseMissing('wishlists', ['user_id' => $customer->id, 'product_id' => $product->id]);
    }

    public function test_toggle_returns_404_for_hidden_product(): void
    {
        $customer = User::factory()->create();
        $product = Product::factory()->inactive()->create();

        $response = $this->actingAs($customer)->postJson(route('api.wishlist.toggle', $product));

        $response->assertNotFound();
        $this->assertDatabaseCount('wishlists', 0);
    }

    /**
     * Hai sản phẩm còn bán: môi trường test bật preventLazyLoading nên thẻ sản phẩm thiếu ảnh/biến thể
     * nạp sẵn (N+1 query) sẽ làm request báo lỗi.
     */
    public function test_page_lists_only_active_wishlisted_products(): void
    {
        $customer = User::factory()->create();
        $dress = Product::factory()->create(['name' => 'Đầm còn bán']);
        $shirt = Product::factory()->create(['name' => 'Áo còn bán']);
        $hidden = Product::factory()->inactive()->create(['name' => 'Áo đã ẩn']);
        ProductVariant::factory()->for($dress)->create();
        ProductVariant::factory()->for($shirt)->create();
        $customer->wishlistProducts()->attach([$dress->id, $shirt->id, $hidden->id]);

        $response = $this->actingAs($customer)->get(route('wishlist.index'));

        $response->assertOk()
            ->assertSee('Đầm còn bán')
            ->assertSee('Áo còn bán')
            ->assertDontSee('Áo đã ẩn');
    }
}
