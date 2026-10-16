<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Trang lỗi thiết kế riêng cho request thường, lỗi dạng JSON cho request gọi bằng fetch (GĐ2). · [TV1]
 */
class ErrorPagesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_unknown_address_shows_branded_404_page(): void
    {
        $response = $this->get('/trang-khong-ton-tai');

        $response->assertNotFound()
            ->assertSee('Không tìm thấy trang')
            ->assertSee('Về trang chủ');
    }

    public function test_customer_opening_admin_sees_reason_on_403_page(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('admin.dashboard'));

        $response->assertForbidden()
            ->assertSee('Bạn không có quyền truy cập')
            ->assertSee('Khu vực này chỉ dành cho quản trị viên.');
    }

    public function test_api_error_is_returned_as_json_for_fetch_requests(): void
    {
        $response = $this->get('/api/san-pham/khong-ton-tai/xem-nhanh');

        $response->assertNotFound()
            ->assertHeader('Content-Type', 'application/json')
            ->assertJsonStructure(['message']);
    }
}
