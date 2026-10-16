<?php

namespace Tests\Feature\Http\Controllers\Client;

use App\Models\Contact;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Form liên hệ: lưu tin nhắn, validation tiếng Việt, chống spam bằng ô bẫy và throttle (GĐ3). · [TV2]
 */
class ContactControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_saves_message_and_thanks_customer(): void
    {
        $response = $this->post(route('contact.store'), [
            'name' => 'Trần Thu Hà',
            'email' => 'Thu.Ha@Example.com',
            'phone' => '0938 111 222',
            'message' => 'Shop ơi đầm lụa còn size S màu hồng không ạ?',
        ]);

        $response->assertRedirectToRoute('contact.create')
            ->assertSessionHas('success', 'Cảm ơn bạn! Bloomie sẽ phản hồi trong vòng 24 giờ làm việc.');
        $this->assertDatabaseHas('contacts', [
            'name' => 'Trần Thu Hà',
            'email' => 'thu.ha@example.com',
            'phone' => '0938111222',
            'message' => 'Shop ơi đầm lụa còn size S màu hồng không ạ?',
            'is_read' => false,
        ]);
    }

    public function test_requires_name_email_and_message(): void
    {
        $response = $this->post(route('contact.store'), []);

        $response->assertSessionHasErrors([
            'name' => 'Họ tên không được để trống.',
            'email' => 'Email không được để trống.',
            'message' => 'Nội dung không được để trống.',
        ]);
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_rejects_message_shorter_than_ten_characters(): void
    {
        $response = $this->post(route('contact.store'), $this->formData(['message' => 'Còn size?']));

        $response->assertSessionHasErrors(['message' => 'Nội dung phải có ít nhất 10 ký tự.']);
    }

    public function test_robot_filling_hidden_website_field_is_rejected(): void
    {
        $response = $this->post(route('contact.store'), $this->formData(['website' => 'https://spam.example']));

        $response->assertSessionHasErrors(['website' => 'Không gửi được tin nhắn, bạn thử lại giúp Bloomie nhé.']);
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_sixth_message_within_a_minute_is_rejected_with_429(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->post(route('contact.store'), $this->formData())->assertRedirectToRoute('contact.create');
        }

        $response = $this->post(route('contact.store'), $this->formData());

        $response->assertTooManyRequests();
        $this->assertSame(5, Contact::query()->count());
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
            'message' => 'Shop ơi đầm lụa còn size S màu hồng không ạ?',
            ...$overrides,
        ];
    }
}
