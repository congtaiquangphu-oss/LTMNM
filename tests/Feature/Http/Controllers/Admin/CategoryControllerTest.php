<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Quản lý danh mục 2 cấp. · [TV4]
 */
class CategoryControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_creates_child_category_with_generated_slug_and_image(): void
    {
        Storage::fake('public');
        $parent = Category::factory()->create(['name' => 'Áo']);

        $response = $this->actingAs($this->admin())->post(route('admin.categories.store'), [
            'name' => 'Áo sơ mi',
            'parent_id' => $parent->id,
            'image' => UploadedFile::fake()->image('anh-goc.jpg', 800, 1000),
        ]);

        $category = Category::query()->where('name', 'Áo sơ mi')->sole();
        $response->assertRedirectToRoute('admin.categories.index')
            ->assertSessionHas('success', 'Đã thêm danh mục “Áo sơ mi”.');
        $this->assertSame('ao-so-mi', $category->slug);
        $this->assertSame($parent->id, $category->parent_id);
        Storage::disk('public')->assertExists($category->image);
    }

    public function test_rejects_child_category_as_parent(): void
    {
        $child = Category::factory()->childOf(Category::factory()->create())->create();

        $response = $this->actingAs($this->admin())->post(route('admin.categories.store'), [
            'name' => 'Cấp ba',
            'parent_id' => $child->id,
        ]);

        $response->assertSessionHasErrors(['parent_id' => 'Danh mục cha phải là một danh mục gốc.']);
        $this->assertDatabaseMissing('categories', ['name' => 'Cấp ba']);
    }

    public function test_category_with_children_cannot_become_a_child(): void
    {
        $root = Category::factory()->create();
        Category::factory()->childOf($root)->create();
        $otherRoot = Category::factory()->create();

        $response = $this->actingAs($this->admin())->put(route('admin.categories.update', $root), [
            'name' => $root->name,
            'parent_id' => $otherRoot->id,
        ]);

        $response->assertSessionHasErrors(['parent_id' => 'Danh mục này đang có danh mục con nên phải giữ là danh mục gốc (hệ thống chỉ có 2 cấp).']);
        $this->assertNull($root->fresh()->parent_id);
    }

    public function test_refuses_to_delete_category_that_still_has_products(): void
    {
        $category = Category::factory()->create(['name' => 'Quần']);
        Product::factory()->for($category)->create();

        $response = $this->actingAs($this->admin())->delete(route('admin.categories.destroy', $category));

        $response->assertSessionHas('error', 'Danh mục “Quần” còn sản phẩm, hãy chuyển sản phẩm sang danh mục khác trước.');
        $this->assertModelExists($category);
    }

    public function test_refuses_to_delete_category_that_still_has_children(): void
    {
        $category = Category::factory()->create(['name' => 'Áo']);
        Category::factory()->childOf($category)->create();

        $response = $this->actingAs($this->admin())->delete(route('admin.categories.destroy', $category));

        $response->assertSessionHas('error', 'Danh mục “Áo” còn danh mục con, hãy chuyển hoặc xóa các danh mục con trước.');
        $this->assertModelExists($category);
    }

    public function test_deletes_empty_category_and_its_uploaded_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('categories/old.jpg', 'ảnh');
        $category = Category::factory()->create(['image' => 'categories/old.jpg']);

        $response = $this->actingAs($this->admin())->delete(route('admin.categories.destroy', $category));

        $response->assertRedirectToRoute('admin.categories.index');
        $this->assertModelMissing($category);
        Storage::disk('public')->assertMissing('categories/old.jpg');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
