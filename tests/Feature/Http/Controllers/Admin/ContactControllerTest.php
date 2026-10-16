<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Contact;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Tin nhắn liên hệ: xem, đánh dấu đã đọc, xóa. · [TV4]
 */
class ContactControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_marks_message_as_read(): void
    {
        $contact = Contact::factory()->create(['name' => 'Khách Hỏi Size']);

        $response = $this->actingAs($this->admin())->patch(route('admin.contacts.read', $contact));

        $response->assertSessionHas('success', 'Đã đánh dấu đã đọc tin của Khách Hỏi Size.');
        $this->assertTrue($contact->fresh()->is_read);
    }

    public function test_deletes_message(): void
    {
        $contact = Contact::factory()->create();

        $response = $this->actingAs($this->admin())->delete(route('admin.contacts.destroy', $contact));

        $response->assertRedirectToRoute('admin.contacts.index');
        $this->assertModelMissing($contact);
    }

    public function test_detail_escapes_message_and_keeps_line_breaks(): void
    {
        $contact = Contact::factory()->create(['message' => "Dòng một <script>alert('xss')</script>\nDòng hai"]);

        $response = $this->actingAs($this->admin())->get(route('admin.contacts.show', $contact));

        $response->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('xss')</script>", false)
            ->assertSee('<br />', false);
    }

    public function test_filters_unread_messages(): void
    {
        Contact::factory()->create(['name' => 'Tin Chưa Đọc']);
        $read = Contact::factory()->create(['name' => 'Tin Đã Đọc']);
        $read->is_read = true;
        $read->save();

        $response = $this->actingAs($this->admin())->get(route('admin.contacts.index', ['status' => 'unread']));

        $response->assertOk()
            ->assertSee('Tin Chưa Đọc')
            ->assertDontSee('Tin Đã Đọc');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
