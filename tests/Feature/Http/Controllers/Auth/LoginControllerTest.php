<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Đăng nhập, đăng xuất (GĐ2 · TV1) và tham số ?redirect= (GĐ4 · TV3 thêm vào LoginController). · [TV1, TV3]
 */
class LoginControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_customer_logs_in_and_goes_home_with_greeting(): void
    {
        $customer = User::factory()->create(['name' => 'Trần Thu Hà', 'email' => 'khach.thu@example.com']);

        $response = $this->post(route('login.store'), ['email' => ' Khach.Thu@Example.com ', 'password' => '12345678']);

        $response->assertRedirectToRoute('home')
            ->assertSessionHas('success', 'Chào mừng Trần Thu Hà quay lại Bloomie!');
        $this->assertAuthenticatedAs($customer);
    }

    public function test_admin_goes_straight_to_dashboard_after_login(): void
    {
        User::factory()->admin()->create(['email' => 'quan.tri@example.com']);

        $response = $this->post(route('login.store'), ['email' => 'quan.tri@example.com', 'password' => '12345678']);

        $response->assertRedirectToRoute('admin.dashboard');
    }

    /**
     * Chống session fixation: trình duyệt gửi lên một session ID có sẵn, đăng nhập xong phải nhận ID khác và CSRF token mới.
     * Test kiểm tra KẾT QUẢ, không kiểm tra dòng code nào tạo ra nó: Auth::attempt() của Laravel 13 đã tự gọi
     * regenerate(true), LoginController gọi thêm một lần theo yêu cầu đề bài.
     */
    public function test_login_issues_new_session_id_and_csrf_token(): void
    {
        User::factory()->create(['email' => 'khach.thu@example.com']);
        $sessionCookie = config('session.cookie');
        $plantedId = str_repeat('a', 40);
        $this->get(route('login'));
        $tokenBeforeLogin = session()->token();

        $response = $this->withCookie($sessionCookie, $plantedId)
            ->post(route('login.store'), ['email' => 'khach.thu@example.com', 'password' => '12345678']);

        $this->assertNotSame($plantedId, $response->getCookie($sessionCookie)->getValue());
        $this->assertNotSame($tokenBeforeLogin, session()->token());
    }

    public function test_wrong_password_shows_vietnamese_error(): void
    {
        User::factory()->create(['email' => 'khach.thu@example.com']);

        $response = $this->post(route('login.store'), ['email' => 'khach.thu@example.com', 'password' => 'sai-mat-khau']);

        $response->assertSessionHasErrors(['email' => 'Email hoặc mật khẩu không đúng.']);
        $this->assertGuest();
    }

    public function test_sixth_attempt_within_a_minute_is_blocked_even_with_correct_password(): void
    {
        $this->freezeTime();
        User::factory()->create(['email' => 'khach.thu@example.com']);

        foreach (range(1, 5) as $attempt) {
            $this->post(route('login.store'), ['email' => 'khach.thu@example.com', 'password' => 'sai-mat-khau']);
        }
        $response = $this->post(route('login.store'), ['email' => 'khach.thu@example.com', 'password' => '12345678']);

        $response->assertSessionHasErrors(['email' => 'Bạn đã đăng nhập sai quá nhiều lần. Vui lòng thử lại sau 60 giây.']);
        $this->assertGuest();
    }

    public function test_locked_account_cannot_log_in(): void
    {
        User::factory()->inactive()->create(['email' => 'khach.thu@example.com']);

        $response = $this->post(route('login.store'), ['email' => 'khach.thu@example.com', 'password' => '12345678']);

        $response->assertSessionHasErrors(['email' => 'Tài khoản của bạn đã bị khóa. Vui lòng liên hệ Bloomie để được hỗ trợ.']);
        $this->assertGuest();
    }

    public function test_remember_me_sets_long_lived_login_cookie(): void
    {
        User::factory()->create(['email' => 'khach.thu@example.com']);

        $response = $this->post(route('login.store'), [
            'email' => 'khach.thu@example.com',
            'password' => '12345678',
            'remember' => '1',
        ]);

        $response->assertCookie(Auth::guard('web')->getRecallerName());
    }

    public function test_logout_clears_session_data(): void
    {
        $response = $this->actingAs(User::factory()->create())
            ->withSession(['cart' => [1 => 2]])
            ->post(route('logout'));

        $response->assertRedirectToRoute('home')
            ->assertSessionHas('success', 'Bạn đã đăng xuất. Hẹn gặp lại!')
            ->assertSessionMissing('cart');
        $this->assertGuest();
    }

    public function test_returns_to_internal_page_given_in_redirect_after_login(): void
    {
        User::factory()->create(['email' => 'khach.thu@example.com']);
        $this->get(route('login', ['redirect' => '/yeu-thich']));

        $response = $this->post(route('login.store'), ['email' => 'khach.thu@example.com', 'password' => '12345678']);

        $response->assertRedirect('/yeu-thich');
    }

    /**
     * @return array<string, array{string}>
     */
    public static function externalRedirects(): array
    {
        return [
            'đường dẫn bắt đầu bằng //' => ['//evil.example/dang-nhap'],
            'địa chỉ tuyệt đối' => ['https://evil.example/dang-nhap'],
        ];
    }

    #[DataProvider('externalRedirects')]
    public function test_ignores_redirect_to_another_site(string $redirect): void
    {
        User::factory()->create(['email' => 'khach.thu@example.com']);
        $this->get(route('login', ['redirect' => $redirect]));

        $response = $this->post(route('login.store'), ['email' => 'khach.thu@example.com', 'password' => '12345678']);

        $response->assertRedirectToRoute('home');
    }
}
