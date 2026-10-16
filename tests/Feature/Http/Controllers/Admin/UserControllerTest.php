<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Quản lý khách hàng: tìm kiếm, lịch sử mua, khóa/mở tài khoản. · [TV4]
 * Việc khách bị khóa bị đăng xuất ở request kế tiếp nằm ở Tests\Feature\Http\Middleware\EnsureUserIsActiveTest.
 */
class UserControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_locks_customer_account(): void
    {
        $customer = User::factory()->create(['name' => 'Khách Bị Khóa']);

        $response = $this->actingAs($this->admin())->patch(route('admin.users.toggle', $customer));

        $response->assertSessionHas('success', 'Đã khóa tài khoản Khách Bị Khóa. Khách sẽ bị đăng xuất ở lần tải trang kế tiếp.');
        $this->assertFalse($customer->fresh()->is_active);
    }

    public function test_unlocks_locked_customer_account(): void
    {
        $customer = User::factory()->inactive()->create(['name' => 'Khách Mở Khóa']);

        $response = $this->actingAs($this->admin())->patch(route('admin.users.toggle', $customer));

        $response->assertSessionHas('success', 'Đã mở khóa tài khoản Khách Mở Khóa.');
        $this->assertTrue($customer->fresh()->is_active);
    }

    public function test_refuses_to_lock_an_admin_account(): void
    {
        $otherAdmin = User::factory()->admin()->create();

        $response = $this->actingAs($this->admin())->patch(route('admin.users.toggle', $otherAdmin));

        $response->assertSessionHas('error', 'Không khóa tài khoản quản trị viên tại trang này.');
        $this->assertTrue($otherAdmin->fresh()->is_active);
    }

    public function test_search_finds_customer_by_phone_number(): void
    {
        User::factory()->create(['name' => 'Khách Tìm Thấy', 'phone' => '0912345678']);
        User::factory()->create(['name' => 'Khách Khác', 'phone' => '0987000111']);

        $response = $this->actingAs($this->admin())->get(route('admin.users.index', ['q' => '12345']));

        $response->assertOk()
            ->assertSee('Khách Tìm Thấy')
            ->assertDontSee('Khách Khác');
    }

    public function test_list_shows_customers_only(): void
    {
        User::factory()->admin()->create(['name' => 'Quản Trị Khác']);
        User::factory()->create(['name' => 'Khách Thường']);

        $response = $this->actingAs($this->admin())->get(route('admin.users.index'));

        $response->assertOk()
            ->assertSee('Khách Thường')
            ->assertDontSee('Quản Trị Khác');
    }

    public function test_detail_shows_purchase_history_and_completed_spending(): void
    {
        $customer = User::factory()->create();
        Order::factory()->for($customer)->completed()->create(['code' => 'BL261001DONE1', 'total' => 450000]);
        Order::factory()->for($customer)->create(['code' => 'BL261002WAIT1', 'total' => 990000]);

        $response = $this->actingAs($this->admin())->get(route('admin.users.show', $customer));

        $response->assertOk()
            ->assertSee('BL261001DONE1')
            ->assertSee('BL261002WAIT1')
            ->assertSee('450.000₫');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
