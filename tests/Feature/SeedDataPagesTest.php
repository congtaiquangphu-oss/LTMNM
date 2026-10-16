<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Mở các trang chính với TOÀN BỘ dữ liệu mẫu của DatabaseSeeder (40 sản phẩm, gần 50 đơn, đánh giá, liên hệ). · [TV1, TV4]
 *
 * VÌ SAO cần: môi trường test bật Model::preventLazyLoading, nhưng lỗi N+1 chỉ lộ ra khi một danh sách có NHIỀU
 * bản ghi. Trang nào quên with() sẽ ném LazyLoadingViolationException và test này thất bại.
 * Mỗi test chạy lại toàn bộ seeder nên chỉ gom thành 2 test (khách và quản trị) cho nhanh.
 *
 * Gọi $this->seed() trong từng test chứ không dùng thuộc tính $seed: CSDL SQLite trong bộ nhớ chỉ được tạo bảng
 * MỘT lần cho cả lượt chạy, nên $seed chỉ có tác dụng khi lớp test này tình cờ chạy đầu tiên. Dữ liệu seed nằm
 * trong transaction của test nên được hoàn tác sau đó, không ảnh hưởng test khác.
 */
class SeedDataPagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_storefront_pages_render_with_sample_data(): void
    {
        $this->seed();
        $customer = User::query()->where('email', 'khach@bloomie.test')->sole();
        $product = Product::query()->active()->orderBy('id')->firstOrFail();
        $rootCategory = Category::query()->roots()->has('children')->orderBy('id')->firstOrFail();
        $cart = ProductVariant::query()->inStock()->orderBy('id')->take(3)->pluck('id')->mapWithKeys(fn (int $id): array => [$id => 1])->all();
        $customerOrder = $customer->orders()->latest('id')->firstOrFail();

        $guestPages = [
            route('home'),
            route('products.index'),
            route('products.index', ['sort' => 'best_selling', 'sale' => 1]),
            route('categories.show', $rootCategory),
            route('products.show', $product),
            route('pages.about'),
            route('pages.size-guide'),
            route('contact.create'),
        ];

        foreach ($guestPages as $url) {
            $this->get($url)->assertOk();
        }

        $this->withSession(['cart' => $cart])->get(route('cart.index'))->assertOk();

        $customerPages = [
            route('account.orders.index'),
            route('account.orders.show', $customerOrder),
            route('wishlist.index'),
            route('products.show', $product),
            route('checkout.index'),
        ];

        foreach ($customerPages as $url) {
            $this->actingAs($customer)->withSession(['cart' => $cart])->get($url)->assertOk();
        }
    }

    public function test_admin_pages_render_with_sample_data(): void
    {
        $this->seed();
        $admin = User::query()->where('email', 'admin@bloomie.test')->sole();
        $customer = User::query()->where('email', 'khach@bloomie.test')->sole();
        $order = Order::query()->has('items', '>', 1)->orderBy('id')->firstOrFail();
        $product = Product::query()->has('images', '>', 1)->orderBy('id')->firstOrFail();

        $pages = [
            route('admin.dashboard'),
            route('admin.categories.index'),
            route('admin.products.index'),
            route('admin.products.index', ['stock' => 'low']),
            route('admin.products.edit', $product),
            route('admin.orders.index'),
            route('admin.orders.show', $order),
            route('admin.orders.print', $order),
            route('admin.users.index'),
            route('admin.users.show', $customer),
            route('admin.coupons.index'),
            route('admin.reviews.index'),
            route('admin.contacts.index'),
            route('admin.contacts.show', Contact::query()->firstOrFail()),
        ];

        foreach ($pages as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }
    }
}
