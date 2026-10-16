<?php

namespace Tests\Feature\Services;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\DashboardService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Số liệu trang Tổng quan: chỉ đơn hoàn thành mới tính doanh thu. · [TV4]
 * Thời điểm cố định 15/10/2026 10:00 để mọi con số so sánh theo tháng là giá trị biết trước.
 */
class DashboardServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_compares_this_month_with_same_period_of_last_month(): void
    {
        $this->travelTo('2026-10-15 10:00:00');
        $this->arrangeMonthlyOrders();

        $cards = app(DashboardService::class)->summaryCards();

        $this->assertSame(500000, $cards['revenue_this_month']);
        $this->assertSame(400000, $cards['revenue_last_month']);
        $this->assertSame(25.0, $cards['revenue_change']);
        $this->assertSame(1, $cards['pending_orders']);
    }

    public function test_revenue_by_month_fills_months_without_orders_with_zero(): void
    {
        $this->travelTo('2026-10-15 10:00:00');
        $this->arrangeMonthlyOrders();

        $chart = app(DashboardService::class)->revenueByMonth(6);

        $this->assertSame(['T5/2026', 'T6/2026', 'T7/2026', 'T8/2026', 'T9/2026', 'T10/2026'], $chart['labels']);
        $this->assertSame([0, 0, 0, 0, 1399000, 500000], $chart['values']);
    }

    public function test_revenue_by_category_rolls_child_categories_into_their_root(): void
    {
        $this->arrangeCategorySales();

        $chart = app(DashboardService::class)->revenueByCategory();

        $this->assertSame(['Váy/Đầm', 'Áo'], $chart['labels']);
        $this->assertSame([500000, 100000], $chart['values']);
    }

    public function test_top_products_are_ranked_by_quantity_sold_in_completed_orders(): void
    {
        $this->arrangeCategorySales();

        $products = app(DashboardService::class)->topProducts(5);

        $this->assertSame(['Đầm dạ hội thử nghiệm', 'Áo thun thử nghiệm'], $products->pluck('name')->all());
        $this->assertSame([2, 1], $products->pluck('sold_quantity')->map(fn ($quantity): int => (int) $quantity)->all());
    }

    public function test_top_customers_are_ranked_by_completed_spending(): void
    {
        $lan = User::factory()->create(['name' => 'Khách Lan']);
        $mai = User::factory()->create(['name' => 'Khách Mai']);
        Order::factory()->for($lan)->completed()->create(['total' => 300000]);
        Order::factory()->for($lan)->completed()->create(['total' => 200000]);
        Order::factory()->for($mai)->completed()->create(['total' => 400000]);
        Order::factory()->for($mai)->create(['total' => 900000]);

        $customers = app(DashboardService::class)->topCustomers(5);

        $this->assertSame(['Khách Lan', 'Khách Mai'], $customers->pluck('name')->all());
        $this->assertSame([500000, 400000], $customers->pluck('total_spent')->map(fn ($total): int => (int) $total)->all());
    }

    public function test_counts_low_stock_variants_of_active_products_only(): void
    {
        $active = Product::factory()->create();
        $hidden = Product::factory()->inactive()->create();
        ProductVariant::factory()->for($active)->create(['size' => 'S', 'stock' => 2]);
        ProductVariant::factory()->for($active)->create(['size' => 'M', 'stock' => 0]);
        ProductVariant::factory()->for($active)->create(['size' => 'L', 'stock' => 10]);
        ProductVariant::factory()->for($hidden)->create(['size' => 'S', 'stock' => 1]);

        $cards = app(DashboardService::class)->summaryCards();

        $this->assertSame(2, $cards['low_stock_variants']);
    }

    public function test_counts_customer_accounts_without_admins(): void
    {
        User::factory()->count(2)->create();
        User::factory()->admin()->create();

        $cards = app(DashboardService::class)->summaryCards();

        $this->assertSame(2, $cards['customers']);
    }

    /**
     * Tháng này (1/10 tới 15/10 10:00): 500.000₫ hoàn thành + 1 đơn chờ.
     * Tháng 9: 400.000₫ trước ngày 15 và 999.000₫ sau ngày 15 (chỉ tính vào biểu đồ, không tính vào "cùng kỳ").
     */
    private function arrangeMonthlyOrders(): void
    {
        Order::factory()->completed()->create(['total' => 500000, 'created_at' => '2026-10-03 09:00:00']);
        Order::factory()->completed()->create(['total' => 400000, 'created_at' => '2026-09-05 09:00:00']);
        Order::factory()->completed()->create(['total' => 999000, 'created_at' => '2026-09-20 09:00:00']);
        Order::factory()->create(['total' => 300000, 'created_at' => '2026-10-04 09:00:00']);
    }

    /**
     * Váy/Đầm (gốc) > Đầm dự tiệc (con): đầm dạ hội bán 2 × 250.000₫. Áo (gốc): áo thun bán 1 × 100.000₫.
     * Thêm 1 đơn CHỜ XÁC NHẬN mua 5 áo thun, không được tính.
     */
    private function arrangeCategorySales(): void
    {
        $dresses = Category::factory()->create(['name' => 'Váy/Đầm']);
        $partyDresses = Category::factory()->childOf($dresses)->create(['name' => 'Đầm dự tiệc']);
        $tops = Category::factory()->create(['name' => 'Áo']);

        $dress = ProductVariant::factory()->for(Product::factory()->for($partyDresses)->create(['name' => 'Đầm dạ hội thử nghiệm']))->create();
        $tee = ProductVariant::factory()->for(Product::factory()->for($tops)->create(['name' => 'Áo thun thử nghiệm']))->create();

        $completed = Order::factory()->status(OrderStatus::Completed)->create();
        OrderItem::factory()->for($completed)->forVariant($dress, 2)->create(['price' => 250000]);
        OrderItem::factory()->for($completed)->forVariant($tee, 1)->create(['price' => 100000]);

        $pending = Order::factory()->create();
        OrderItem::factory()->for($pending)->forVariant($tee, 5)->create(['price' => 100000]);
    }
}
