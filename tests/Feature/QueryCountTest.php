<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Contact;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Chặn lỗi N+1 query: số câu SQL của mỗi trang KHÔNG được tăng khi dữ liệu nhiều lên (GĐ6). · [TV1]
 *
 * VÌ SAO cần thêm test này dù môi trường test đã bật preventLazyLoading: preventLazyLoading chỉ bắt lỗi quên with()
 * của quan hệ; còn view lỡ gọi một truy vấn trong vòng lặp, VD $product->reviews()->avg('rating') cho từng thẻ
 * sản phẩm, thì nó không bắt được. Test đo số câu SQL của từng trang khi có ít bản ghi, thêm bản ghi rồi đo lại:
 * hai lần bằng nhau nghĩa là trang chạy một số câu SQL cố định, không có N+1.
 */
class QueryCountTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_storefront_pages_run_fixed_number_of_queries(): void
    {
        $category = Category::factory()->create();
        $product = $this->createSellingProducts($category, 1)->first();
        $pages = [
            'trang chủ' => route('home'),
            'tất cả sản phẩm' => route('products.index'),
            'danh mục' => route('categories.show', $category),
            'chi tiết sản phẩm' => route('products.show', $product),
            'API lọc sản phẩm' => route('api.products.filter'),
            'API xem nhanh' => route('api.products.quick-view', $product),
        ];

        $this->createSellingProducts($category, 2);
        Review::factory()->count(2)->for($product)->create();
        $fewRecords = $this->countQueriesPerPage($pages);

        $this->createSellingProducts($category, 5);
        Review::factory()->count(5)->for($product)->create();
        $manyRecords = $this->countQueriesPerPage($pages);

        $this->assertSame($fewRecords, $manyRecords);
    }

    public function test_customer_pages_run_fixed_number_of_queries(): void
    {
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->completed()->create();
        $pages = [
            'đơn hàng của tôi' => route('account.orders.index'),
            'chi tiết đơn' => route('account.orders.show', $order),
            'yêu thích' => route('wishlist.index'),
            'giỏ hàng' => route('cart.index'),
            'thanh toán' => route('checkout.index'),
        ];

        $this->growCustomerData($customer, $order, 2);
        $fewRecords = $this->countQueriesPerPage($pages, $customer, ['cart' => $this->cartOf($customer)]);

        $this->growCustomerData($customer, $order, 5);
        $manyRecords = $this->countQueriesPerPage($pages, $customer, ['cart' => $this->cartOf($customer)]);

        $this->assertSame($fewRecords, $manyRecords);
    }

    public function test_admin_pages_run_fixed_number_of_queries(): void
    {
        $admin = User::factory()->admin()->create();
        $customer = User::factory()->create();
        $order = Order::factory()->for($customer)->create();
        $pages = [
            'tổng quan' => route('admin.dashboard'),
            'danh mục' => route('admin.categories.index'),
            'sản phẩm' => route('admin.products.index'),
            'đơn hàng' => route('admin.orders.index'),
            'chi tiết đơn' => route('admin.orders.show', $order),
            'in hóa đơn' => route('admin.orders.print', $order),
            'khách hàng' => route('admin.users.index'),
            'chi tiết khách' => route('admin.users.show', $customer),
            'mã giảm giá' => route('admin.coupons.index'),
            'đánh giá' => route('admin.reviews.index'),
            'liên hệ' => route('admin.contacts.index'),
        ];

        $this->growAdminData($customer, $order, 2);
        $fewRecords = $this->countQueriesPerPage($pages, $admin);

        $this->growAdminData($customer, $order, 5);
        $manyRecords = $this->countQueriesPerPage($pages, $admin);

        $this->assertSame($fewRecords, $manyRecords);
    }

    /**
     * Mở lần lượt từng trang và đếm số câu SQL mà trang đó chạy.
     *
     * @param  array<string, string>  $pages  tên trang => URL
     * @param  array<string, mixed>  $session
     * @return array<string, int> tên trang => số câu SQL
     */
    private function countQueriesPerPage(array $pages, ?User $user = null, array $session = []): array
    {
        $counts = [];

        foreach ($pages as $name => $url) {
            if ($user !== null) {
                $this->actingAs($user);
            }

            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->withSession($session)->get($url)->assertOk();
            $counts[$name] = count(DB::getQueryLog());
            DB::disableQueryLog();
        }

        return $counts;
    }

    /**
     * $count sản phẩm đang bán, mỗi sản phẩm 2 biến thể, 2 ảnh, 1 đánh giá và đã bán 1 chiếc trong một đơn hoàn thành.
     *
     * @return Collection<int, Product>
     */
    private function createSellingProducts(Category $category, int $count): Collection
    {
        $products = Product::factory()
            ->count($count)
            ->for($category)
            ->has(ProductVariant::factory()->count(2), 'variants')
            ->has(ProductImage::factory()->count(2), 'images')
            ->has(Review::factory(), 'reviews')
            ->create();

        foreach ($products as $product) {
            OrderItem::factory()->for(Order::factory()->completed())->forVariant($product->variants->first())->create();
        }

        return $products;
    }

    /**
     * Thêm cho khách $count đơn hàng (mỗi đơn 2 dòng), $count sản phẩm yêu thích, và thêm $count dòng vào đơn $order.
     */
    private function growCustomerData(User $customer, Order $order, int $count): void
    {
        $products = $this->createSellingProducts(Category::factory()->create(), $count);

        foreach ($products as $product) {
            $customerOrder = Order::factory()->for($customer)->create();
            OrderItem::factory()->for($customerOrder)->forVariant($product->variants[0])->create();
            OrderItem::factory()->for($customerOrder)->forVariant($product->variants[1])->create();
            OrderItem::factory()->for($order)->forVariant($product->variants[0])->create();
        }

        $customer->wishlistProducts()->attach($products->modelKeys());
    }

    /**
     * Giỏ hàng gồm 1 chiếc của mỗi biến thể còn hàng mà khách đã từng đặt (giỏ dài ra khi dữ liệu nhiều lên).
     *
     * @return array<int, int> id biến thể => số lượng
     */
    private function cartOf(User $customer): array
    {
        return ProductVariant::query()
            ->inStock()
            ->whereHas('orderItems.order', fn ($query) => $query->whereBelongsTo($customer))
            ->pluck('id')
            ->mapWithKeys(fn (int $id): array => [$id => 1])
            ->all();
    }

    /**
     * Thêm $count bản ghi cho mọi bảng mà trang quản trị liệt kê.
     */
    private function growAdminData(User $customer, Order $order, int $count): void
    {
        $parent = Category::factory()->create();
        Category::factory()->count($count)->childOf($parent)->create();
        $products = $this->createSellingProducts($parent, $count);

        foreach ($products as $product) {
            OrderItem::factory()->for($order)->forVariant($product->variants[0])->create();
            Order::factory()->for($customer)->completed()->create();
        }

        User::factory()->count($count)->create();
        Coupon::factory()->count($count)->create();
        Contact::factory()->count($count)->create();
    }
}
