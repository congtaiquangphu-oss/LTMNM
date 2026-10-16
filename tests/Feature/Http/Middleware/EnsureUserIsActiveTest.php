<?php

namespace Tests\Feature\Http\Middleware;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Tài khoản bị admin khóa thì bị đăng xuất ngay ở request kế tiếp (middleware của GĐ2, TV1). · [TV1, TV4]
 */
class EnsureUserIsActiveTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_locked_customer_is_logged_out_and_sent_to_login(): void
    {
        $customer = User::factory()->inactive()->create();

        $response = $this->actingAs($customer)->get(route('account.edit'));

        $response->assertRedirectToRoute('login')
            ->assertSessionHas('error', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Bloomie để được hỗ trợ.');
        $this->assertGuest();
    }

    public function test_locked_customer_gets_401_on_api_requests(): void
    {
        $customer = User::factory()->inactive()->create();

        $response = $this->actingAs($customer)->getJson(route('api.cart.show'));

        $response->assertUnauthorized()
            ->assertJsonPath('message', 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Bloomie để được hỗ trợ.');
        $this->assertGuest();
    }
}
