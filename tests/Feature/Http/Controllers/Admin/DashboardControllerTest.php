<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use Tests\TestCase;

/**
 * Trang Tổng quan và quyền vào khu vực quản trị. · [TV4]
 * Con số chi tiết của dashboard nằm ở Tests\Feature\Services\DashboardServiceTest.
 */
class DashboardControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('admin.dashboard'));

        $response->assertRedirectToRoute('login');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function adminPages(): array
    {
        return [
            'tổng quan' => ['admin.dashboard'],
            'danh mục' => ['admin.categories.index'],
            'sản phẩm' => ['admin.products.index'],
            'đơn hàng' => ['admin.orders.index'],
            'khách hàng' => ['admin.users.index'],
            'mã giảm giá' => ['admin.coupons.index'],
            'đánh giá' => ['admin.reviews.index'],
            'liên hệ' => ['admin.contacts.index'],
        ];
    }

    #[DataProvider('adminPages')]
    #[Group('de-bai')]
    public function test_customer_gets_403_on_admin_pages(string $routeName): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route($routeName));

        $response->assertForbidden();
    }

    #[DataProvider('adminPages')]
    public function test_admin_opens_every_admin_page(string $routeName): void
    {
        $response = $this->actingAs(User::factory()->admin()->create())->get(route($routeName));

        $response->assertOk();
    }

    public function test_dashboard_lists_latest_orders(): void
    {
        Order::factory()->create(['code' => 'BL261015NEW01']);

        $response = $this->actingAs(User::factory()->admin()->create())->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('Doanh thu tháng này')
            ->assertSee('BL261015NEW01');
    }
}
