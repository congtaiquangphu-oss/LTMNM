<?php

namespace Tests\Feature\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Đăng ký tài khoản khách hàng (GĐ2). · [TV1]
 */
class RegisterControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_registers_customer_with_hashed_password_and_logs_in(): void
    {
        $response = $this->post(route('register.store'), $this->formData([
            'email' => '  Thu.Ha@Example.com ',
            'phone' => '0938 111 222',
        ]));

        $user = User::query()->sole();
        $response->assertRedirectToRoute('home')
            ->assertSessionHas('success', 'Chào mừng bạn đến với Bloomie! Nhập mã BLOOMIE10 khi thanh toán để được giảm 10%.');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('thu.ha@example.com', $user->email);
        $this->assertSame('0938111222', $user->phone);
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertTrue($user->is_active);
        $this->assertNotSame('matkhau123', $user->password);
        $this->assertTrue(Hash::check('matkhau123', $user->password));
    }

    public function test_ignores_role_sent_by_a_modified_form(): void
    {
        $this->post(route('register.store'), $this->formData(['role' => 'admin']));

        $this->assertSame(UserRole::Customer, User::query()->sole()->role);
    }

    public function test_rejects_email_that_already_has_an_account(): void
    {
        User::factory()->create(['email' => 'thu.ha@example.com']);

        $response = $this->post(route('register.store'), $this->formData());

        $response->assertSessionHasErrors(['email' => 'Email này đã có tài khoản. Bạn hãy đăng nhập hoặc dùng email khác.']);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    /**
     * @return array<string, array{array<string, string>, string, string}>
     */
    public static function invalidForms(): array
    {
        return [
            'họ tên để trống' => [['name' => ''], 'name', 'Họ tên không được để trống.'],
            'mật khẩu dưới 8 ký tự' => [['password' => '1234567', 'password_confirmation' => '1234567'], 'password', 'Mật khẩu phải có ít nhất 8 ký tự.'],
            'xác nhận mật khẩu không khớp' => [['password_confirmation' => 'matkhau999'], 'password', 'Xác nhận mật khẩu không khớp.'],
            'số điện thoại sai định dạng' => [['phone' => '12345'], 'phone', 'Số điện thoại phải gồm 10 chữ số và bắt đầu bằng số 0.'],
        ];
    }

    /**
     * @param  array<string, string>  $overrides
     */
    #[DataProvider('invalidForms')]
    public function test_rejects_invalid_form_with_vietnamese_message(array $overrides, string $field, string $message): void
    {
        $response = $this->post(route('register.store'), $this->formData($overrides));

        $response->assertSessionHasErrors([$field => $message]);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_logged_in_customer_is_sent_home_from_register_page(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('register'));

        $response->assertRedirectToRoute('home');
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function formData(array $overrides = []): array
    {
        return [
            'name' => 'Trần Thu Hà',
            'email' => 'thu.ha@example.com',
            'phone' => '0938111222',
            'password' => 'matkhau123',
            'password_confirmation' => 'matkhau123',
            ...$overrides,
        ];
    }
}
