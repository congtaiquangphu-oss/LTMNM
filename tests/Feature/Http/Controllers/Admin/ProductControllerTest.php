<?php

namespace Tests\Feature\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Quản lý sản phẩm: ảnh, biến thể, bật/tắt, xóa kèm file ảnh. · [TV4]
 * Storage::fake('public'): ảnh được lưu vào ổ đĩa ảo trong bộ nhớ, không đụng tới thư mục storage thật.
 */
class ProductControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_creates_product_with_variants_images_and_generated_sku(): void
    {
        Storage::fake('public');
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin())->post(route('admin.products.store'), [
            ...$this->productData($category),
            'images' => [UploadedFile::fake()->image('dam-1.jpg', 600, 800), UploadedFile::fake()->image('dam-2.png', 600, 800)],
        ]);

        $product = Product::query()->where('name', 'Đầm lụa thử nghiệm')->sole();
        $response->assertRedirectToRoute('admin.products.edit', $product)
            ->assertSessionHas('success', 'Đã thêm sản phẩm “Đầm lụa thử nghiệm”.');
        $this->assertSame('dam-lua-thu-nghiem', $product->slug);
        $this->assertSame(450000, $product->price);
        $this->assertDatabaseHas('product_variants', ['product_id' => $product->id, 'size' => 'M', 'color' => 'Hồng phấn', 'stock' => 12, 'sku' => sprintf('BL%03d-M-HONGPHAN', $product->id)]);
        $this->assertDatabaseHas('product_variants', ['product_id' => $product->id, 'size' => 'L', 'sku' => 'DAM-L-DEN', 'stock' => 3]);
        $this->assertSame(2, $product->images()->count());
        Storage::disk('public')->assertExists($product->images->pluck('path')->all());
        $this->assertSame($product->images->first()->path, $product->thumbnail);
    }

    public function test_rejects_upload_that_is_not_an_image(): void
    {
        Storage::fake('public');
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin())->post(route('admin.products.store'), [
            ...$this->productData($category),
            'images' => [UploadedFile::fake()->create('virus.php', 10, 'application/x-php')],
        ]);

        $response->assertSessionHasErrors(['images.0' => 'Ảnh chỉ nhận định dạng JPG, PNG hoặc WEBP.']);
        $this->assertDatabaseCount('products', 0);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_rejects_image_larger_than_2mb(): void
    {
        Storage::fake('public');
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin())->post(route('admin.products.store'), [
            ...$this->productData($category),
            'images' => [UploadedFile::fake()->image('to.jpg')->size(3000)],
        ]);

        $response->assertSessionHasErrors(['images.0' => 'Mỗi ảnh tối đa 2MB.']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_rejects_two_rows_with_same_size_and_color(): void
    {
        $category = Category::factory()->create();
        $data = $this->productData($category);
        $data['variants'][1] = ['size' => 'M', 'color' => 'hồng phấn', 'color_hex' => '#F4C2C2', 'sku' => '', 'stock' => 1];

        $response = $this->actingAs($this->admin())->post(route('admin.products.store'), $data);

        $response->assertSessionHasErrors(['variants.1.color' => 'Dòng 2 trùng size và màu với dòng 1.']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_rejects_sku_already_used_by_another_product(): void
    {
        ProductVariant::factory()->create(['sku' => 'DAM-L-DEN']);
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin())->post(route('admin.products.store'), $this->productData($category));

        $response->assertSessionHasErrors(['variants.1.sku' => 'Mã SKU DAM-L-DEN đã được dùng cho một biến thể khác.']);
        $this->assertDatabaseMissing('products', ['name' => 'Đầm lụa thử nghiệm']);
    }

    public function test_rejects_sale_price_not_lower_than_price(): void
    {
        $category = Category::factory()->create();

        $response = $this->actingAs($this->admin())->post(route('admin.products.store'), [
            ...$this->productData($category),
            'sale_price' => '450.000',
        ]);

        $response->assertSessionHasErrors(['sale_price' => 'Giá khuyến mãi phải nhỏ hơn giá gốc.']);
    }

    public function test_update_syncs_variants_and_reorders_images(): void
    {
        Storage::fake('public');
        $product = Product::factory()->create();
        $kept = ProductVariant::factory()->for($product)->create(['size' => 'S', 'color' => 'Kem', 'stock' => 5]);
        $removed = ProductVariant::factory()->for($product)->create(['size' => 'M', 'color' => 'Kem', 'stock' => 5]);
        $first = ProductImage::factory()->for($product)->create(['path' => 'products/a.jpg', 'sort_order' => 0]);
        $second = ProductImage::factory()->for($product)->create(['path' => 'products/b.jpg', 'sort_order' => 1]);

        $response = $this->actingAs($this->admin())->put(route('admin.products.update', $product), [
            'name' => $product->name,
            'slug' => $product->slug,
            'category_id' => $product->category_id,
            'price' => $product->price,
            'is_active' => '1',
            'variants' => [
                ['id' => $kept->id, 'size' => 'S', 'color' => 'Kem', 'color_hex' => '#F3E9DC', 'sku' => $kept->sku, 'stock' => 9],
                ['id' => '', 'size' => 'XL', 'color' => 'Kem', 'color_hex' => '#F3E9DC', 'sku' => '', 'stock' => 4],
            ],
            'image_order' => [$second->id, $first->id],
        ]);

        $response->assertRedirectToRoute('admin.products.edit', $product);
        $this->assertSame(9, $kept->fresh()->stock);
        $this->assertModelMissing($removed);
        $this->assertDatabaseHas('product_variants', ['product_id' => $product->id, 'size' => 'XL', 'stock' => 4]);
        $this->assertSame(0, $second->fresh()->sort_order);
        $this->assertSame(1, $first->fresh()->sort_order);
        $this->assertSame('products/b.jpg', $product->fresh()->thumbnail);
    }

    public function test_deleting_product_removes_uploaded_files_and_keeps_order_history(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/x.jpg', 'ảnh');
        $variant = ProductVariant::factory()->create();
        $product = $variant->product;
        ProductImage::factory()->for($product)->create(['path' => 'products/x.jpg']);
        $item = OrderItem::factory()->for(Order::factory()->completed()->create())->forVariant($variant)->create();

        $response = $this->actingAs($this->admin())->delete(route('admin.products.destroy', $product));

        $response->assertRedirectToRoute('admin.products.index');
        $this->assertModelMissing($product);
        Storage::disk('public')->assertMissing('products/x.jpg');
        $this->assertDatabaseHas('order_items', ['id' => $item->id, 'product_variant_id' => null, 'product_name' => $product->name]);
    }

    public function test_deleting_image_moves_thumbnail_to_next_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/a.jpg', 'ảnh');
        $product = Product::factory()->create(['thumbnail' => 'products/a.jpg']);
        $cover = ProductImage::factory()->for($product)->create(['path' => 'products/a.jpg', 'sort_order' => 0]);
        ProductImage::factory()->for($product)->create(['path' => 'products/b.jpg', 'sort_order' => 1]);

        $response = $this->actingAs($this->admin())->delete(route('admin.products.images.destroy', $cover));

        $response->assertSessionHas('success', 'Đã xóa ảnh.');
        $this->assertModelMissing($cover);
        $this->assertSame('products/b.jpg', $product->fresh()->thumbnail);
        Storage::disk('public')->assertMissing('products/a.jpg');
    }

    public function test_toggle_hides_active_product(): void
    {
        $product = Product::factory()->create(['name' => 'Áo thử nghiệm']);

        $response = $this->actingAs($this->admin())->patch(route('admin.products.toggle', $product), ['field' => 'is_active']);

        $response->assertSessionHas('success', '“Áo thử nghiệm”: Đã ẩn.');
        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_toggle_rejects_unknown_field(): void
    {
        $product = Product::factory()->create();

        $response = $this->actingAs($this->admin())->patch(route('admin.products.toggle', $product), ['field' => 'price']);

        $response->assertSessionHasErrors('field');
    }

    public function test_index_filters_products_with_low_stock(): void
    {
        $low = ProductVariant::factory()->for(Product::factory()->create(['name' => 'Sắp hết hàng']))->create(['stock' => 2]);
        ProductVariant::factory()->for(Product::factory()->create(['name' => 'Còn nhiều hàng']))->create(['stock' => 40]);

        $response = $this->actingAs($this->admin())->get(route('admin.products.index', ['stock' => 'low']));

        $response->assertOk()
            ->assertSee($low->product->name)
            ->assertDontSee('Còn nhiều hàng');
    }

    public function test_index_finds_product_by_sku(): void
    {
        ProductVariant::factory()->for(Product::factory()->create(['name' => 'Chân váy tìm thấy']))->create(['sku' => 'CV-TIMTHAY-M']);
        Product::factory()->create(['name' => 'Áo không liên quan']);

        $response = $this->actingAs($this->admin())->get(route('admin.products.index', ['q' => 'timthay']));

        $response->assertOk()
            ->assertSee('Chân váy tìm thấy')
            ->assertDontSee('Áo không liên quan');
    }

    /**
     * @return array<string, mixed>
     */
    private function productData(Category $category): array
    {
        return [
            'name' => 'Đầm lụa thử nghiệm',
            'category_id' => $category->id,
            'price' => '450.000',
            'description' => 'Lụa mềm, phom suông.',
            'is_active' => '1',
            'variants' => [
                ['id' => '', 'size' => 'M', 'color' => 'Hồng phấn', 'color_hex' => '#f4c2c2', 'sku' => '', 'stock' => 12],
                ['id' => '', 'size' => 'L', 'color' => 'Đen', 'color_hex' => '#222222', 'sku' => 'dam-l-den', 'stock' => 3],
            ],
        ];
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }
}
