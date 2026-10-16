<?php

namespace Tests\Feature\Http\Controllers\Client;

use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Hồ sơ cá nhân và đổi mật khẩu (GĐ2). · [TV1]
 */
class AccountControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get(route('account.edit'));

        $response->assertRedirectToRoute('login');
    }

    public function test_updates_profile_with_normalised_email_and_phone(): void
    {
        $customer = User::factory()->create();

        $response = $this->actingAs($customer)
            ->from(route('account.edit'))
            ->put(route('account.update'), [
                'name' => ' Trần Thu Hà ',
                'email' => 'Thu.Ha@Example.com',
                'phone' => '0938 111 222',
                'address' => '12 Nguyễn Huệ, Phường Sài Gòn, TP. Hồ Chí Minh',
            ]);

        $response->assertRedirectToRoute('account.edit')
            ->assertSessionHas('success', 'Đã lưu thông tin hồ sơ.');
        $this->assertDatabaseHas('users', [
            'id' => $customer->id,
            'name' => 'Trần Thu Hà',
            'email' => 'thu.ha@example.com',
            'phone' => '0938111222',
            'address' => '12 Nguyễn Huệ, Phường Sài Gòn, TP. Hồ Chí Minh',
        ]);
    }

    public function test_saving_profile_with_own_email_is_not_a_duplicate(): void
    {
        $customer = User::factory()->create(['email' => 'thu.ha@example.com']);

        $response = $this->actingAs($customer)->put(route('account.update'), ['name' => 'Thu Hà', 'email' => 'thu.ha@example.com']);

        $response->assertSessionHasNoErrors();
    }

    public function test_rejects_email_of_another_account(): void
    {
        $customer = User::factory()->create(['email' => 'thu.ha@example.com']);
        User::factory()->create(['email' => 'nguoi.khac@example.com']);

        $response = $this->actingAs($customer)->put(route('account.update'), ['name' => 'Thu Hà', 'email' => 'nguoi.khac@example.com']);

        $response->assertSessionHasErrors(['email' => 'Email này đã có tài khoản. Bạn hãy đăng nhập hoặc dùng email khác.']);
        $this->assertSame('thu.ha@example.com', $customer->fresh()->email);
    }

    public function test_changes_password_when_current_password_is_correct(): void
    {
        $customer = User::factory()->create();

        $response = $this->actingAs($customer)->put(route('account.password'), [
            'current_password' => '12345678',
            'password' => 'matkhaumoi9',
            'password_confirmation' => 'matkhaumoi9',
        ]);

        $response->assertSessionHasNoErrors()
            ->assertSessionHas('success', 'Đã đổi mật khẩu. Lần đăng nhập sau hãy dùng mật khẩu mới nhé.');
        $this->assertTrue(Hash::check('matkhaumoi9', $customer->fresh()->password));
    }

    public function test_rejects_wrong_current_password(): void
    {
        $customer = User::factory()->create();

        $response = $this->actingAs($customer)->put(route('account.password'), [
            'current_password' => 'doan-bua',
            'password' => 'matkhaumoi9',
            'password_confirmation' => 'matkhaumoi9',
        ]);

        // Lỗi nằm trong túi lỗi riêng "updatePassword" để không lẫn với lỗi của form hồ sơ cùng trang
        $response->assertSessionHasErrorsIn('updatePassword', ['current_password' => 'Mật khẩu hiện tại không đúng.']);
        $this->assertTrue(Hash::check('12345678', $customer->fresh()->password));
    }

    public function test_rejects_new_password_identical_to_current_one(): void
    {
        $customer = User::factory()->create();

        $response = $this->actingAs($customer)->put(route('account.password'), [
            'current_password' => '12345678',
            'password' => '12345678',
            'password_confirmation' => '12345678',
        ]);

        $response->assertSessionHasErrorsIn('updatePassword', ['password' => 'Mật khẩu mới phải khác mật khẩu hiện tại.']);
    }
}
