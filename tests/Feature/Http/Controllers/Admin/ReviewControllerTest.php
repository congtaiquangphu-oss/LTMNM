<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

/**
 * Kiểm duyệt đánh giá. · [TV4]
 */
class ReviewControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_hides_visible_review(): void
    {
        $review = Review::factory()->create();

        $response = $this->actingAs($this->admin())->patch(route('admin.reviews.toggle', $review));

        $response->assertSessionHas('success', 'Đã ẩn đánh giá khỏi trang sản phẩm.');
        $this->assertFalse($review->fresh()->is_visible);
    }

    public function test_deletes_review(): void
    {
        $review = Review::factory()->create();

        $response = $this->actingAs($this->admin())->delete(route('admin.reviews.destroy', $review));

        $response->assertSessionHas('success', 'Đã xóa đánh giá.');
        $this->assertModelMissing($review);
    }

    public function test_filters_hidden_reviews(): void
    {
        Review::factory()->create(['comment' => 'Đánh giá đang hiện']);
        $hidden = Review::factory()->create(['comment' => 'Đánh giá spam đã ẩn']);
        $hidden->is_visible = false;
        $hidden->save();

        $response = $this->actingAs($this->admin())->get(route('admin.reviews.index', ['visibility' => 'hidden']));

        $response->assertOk()
            ->assertSee('Đánh giá spam đã ẩn')
            ->assertDontSee('Đánh giá đang hiện');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
