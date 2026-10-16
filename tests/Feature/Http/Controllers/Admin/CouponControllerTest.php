<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Coupon;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Quản lý mã giảm giá. · [TV4]
 */
class CouponControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_creates_coupon_with_uppercase_code_and_whole_last_day(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.coupons.store'), [
            'code' => ' tet2027 ',
            'type' => 'percent',
            'value' => '15',
            'max_discount' => '120.000',
            'min_order' => '500.000',
            'max_uses' => '100',
            'starts_at' => '2027-01-20',
            'expires_at' => '2027-02-10',
            'is_active' => '1',
        ]);

        $response->assertRedirectToRoute('admin.coupons.index')
            ->assertSessionHas('success', 'Đã tạo mã TET2027.');
        $coupon = Coupon::query()->where('code', 'TET2027')->sole();
        $this->assertSame(120000, $coupon->max_discount);
        $this->assertSame(500000, $coupon->min_order);
        $this->assertSame('2027-01-20 00:00:00', $coupon->starts_at->format('Y-m-d H:i:s'));
        $this->assertSame('2027-02-10 23:59:59', $coupon->expires_at->format('Y-m-d H:i:s'));
    }

    public function test_fixed_coupon_ignores_max_discount(): void
    {
        $this->actingAs($this->admin())->post(route('admin.coupons.store'), [
            'code' => 'GIAM30K',
            'type' => 'fixed',
            'value' => '30.000',
            'max_discount' => '999.000',
            'min_order' => '0',
            'is_active' => '1',
        ]);

        $this->assertDatabaseHas('coupons', ['code' => 'GIAM30K', 'value' => 30000, 'max_discount' => null]);
    }

    public function test_rejects_percent_above_100(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.coupons.store'), [
            'code' => 'QUA100',
            'type' => 'percent',
            'value' => '150',
            'min_order' => '0',
        ]);

        $response->assertSessionHasErrors(['value' => 'Mã giảm theo phần trăm chỉ được từ 1 đến 100.']);
        $this->assertDatabaseMissing('coupons', ['code' => 'QUA100']);
    }

    public function test_rejects_expiry_before_start(): void
    {
        $response = $this->actingAs($this->admin())->post(route('admin.coupons.store'), [
            'code' => 'NGAYSAI',
            'type' => 'fixed',
            'value' => '50000',
            'min_order' => '0',
            'starts_at' => '2027-03-10',
            'expires_at' => '2027-03-01',
        ]);

        $response->assertSessionHasErrors(['expires_at' => 'Ngày hết hạn phải sau hoặc bằng ngày bắt đầu.']);
    }

    public function test_rejects_duplicate_code(): void
    {
        Coupon::factory()->create(['code' => 'BLOOMIE10']);

        $response = $this->actingAs($this->admin())->post(route('admin.coupons.store'), [
            'code' => 'bloomie10',
            'type' => 'percent',
            'value' => '10',
            'min_order' => '0',
        ]);

        $response->assertSessionHasErrors(['code' => 'Mã này đã tồn tại.']);
    }

    public function test_max_uses_cannot_drop_below_used_count(): void
    {
        $coupon = Coupon::factory()->create(['code' => 'DADUNG', 'used_count' => 12, 'max_uses' => 50]);

        $response = $this->actingAs($this->admin())->put(route('admin.coupons.update', $coupon), [
            'code' => 'DADUNG',
            'type' => 'percent',
            'value' => '10',
            'min_order' => '0',
            'max_uses' => '5',
        ]);

        $response->assertSessionHasErrors(['max_uses' => 'Số lượt tối đa không được nhỏ hơn 12 (số lượt đã dùng).']);
        $this->assertSame(50, $coupon->fresh()->max_uses);
    }

    public function test_deleting_coupon_keeps_discount_on_old_orders(): void
    {
        $coupon = Coupon::factory()->create();
        $order = Order::factory()->create(['coupon_id' => $coupon->id, 'discount' => 40000]);

        $response = $this->actingAs($this->admin())->delete(route('admin.coupons.destroy', $coupon));

        $response->assertRedirectToRoute('admin.coupons.index');
        $this->assertModelMissing($coupon);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'coupon_id' => null, 'discount' => 40000]);
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
