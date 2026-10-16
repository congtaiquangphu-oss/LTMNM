<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\HasSlug;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, HasSlug;

    /**
     * Sản phẩm tạo trong số ngày này được gắn nhãn "NEW".
     */
    public const NEW_ARRIVAL_DAYS = 30;

    /**
     * Giá khách thực trả viết bằng SQL (giá sale nếu đang giảm, ngược lại giá gốc),
     * dùng để lọc và sắp xếp theo giá ngay trong CSDL. · [TV2]
     */
    public const FINAL_PRICE_SQL = 'CASE WHEN products.sale_price IS NOT NULL AND products.sale_price < products.price THEN products.sale_price ELSE products.price END';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'material',
        'price',
        'sale_price',
        'thumbnail',
        'is_featured',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Cột là DECIMAL(12,0); tiền Việt không có phần lẻ nên ép về số nguyên để PHP cộng trừ chính xác
            'price' => 'integer',
            'sale_price' => 'integer',
            'is_featured' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Chỉ các đánh giá đang hiển thị (admin chưa ẩn), dùng ở trang chi tiết và khi tính điểm trung bình.
     */
    public function visibleReviews(): HasMany
    {
        return $this->reviews()->where('is_visible', true);
    }

    /**
     * Những khách đã "thả tim" sản phẩm này (chiều ngược lại của User::wishlistProducts).
     */
    public function wishlistedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'wishlists')->withPivot('created_at');
    }

    /**
     * Các dòng đơn hàng của sản phẩm, đi "xuyên" qua bảng trung gian product_variants:
     * products 1-n product_variants 1-n order_items. Dùng để tính sản phẩm bán chạy.
     */
    public function orderItems(): HasManyThrough
    {
        return $this->hasManyThrough(OrderItem::class, ProductVariant::class);
    }

    /**
     * Sản phẩm đang bán (admin chưa ẩn): Product::active()->get().
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeFeatured(Builder $query): void
    {
        $query->where('is_featured', true);
    }

    public function scopeOnSale(Builder $query): void
    {
        $query->whereNotNull('sale_price')->whereColumn('sale_price', '<', 'price');
    }

    /**
     * Lọc theo danh mục, gồm cả sản phẩm của danh mục con
     * (chọn "Áo" thì thấy cả "Áo sơ mi", "Áo thun"...).
     */
    public function scopeInCategory(Builder $query, Category $category): void
    {
        $query->whereIn('category_id', $category->selfAndChildrenIds());
    }

    /**
     * Thêm cột sold_quantity = tổng số lượng đã bán trong các đơn HOÀN THÀNH, dùng cho "Bán chạy nhất". · [TV2]
     *
     * SQL tương đương (subquery tương quan, chạy cho từng dòng products):
     *   (SELECT COALESCE(SUM(order_items.quantity), 0) FROM order_items
     *      JOIN product_variants ON product_variants.id = order_items.product_variant_id
     *      JOIN orders ON orders.id = order_items.order_id
     *    WHERE product_variants.product_id = products.id AND orders.status = 'completed') AS sold_quantity
     */
    public function scopeWithSoldQuantity(Builder $query): void
    {
        $query->addSelect(['sold_quantity' => OrderItem::query()
            ->selectRaw('COALESCE(SUM(order_items.quantity), 0)')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereColumn('product_variants.product_id', 'products.id')
            ->where('orders.status', OrderStatus::Completed),
        ]);
    }

    /**
     * Màu mặc định = màu của biến thể còn hàng đầu tiên. Nút "thêm nhanh theo size" trên thẻ sản phẩm
     * thêm đúng biến thể (màu mặc định, size được bấm). Cần nạp sẵn quan hệ variants.
     */
    public function defaultColor(): ?string
    {
        return $this->variants->first(fn (ProductVariant $variant): bool => $variant->stock > 0)?->color
            ?? $this->variants->first()?->color;
    }

    /**
     * Mỗi size một biến thể của màu mặc định, xếp theo thứ tự S → M → L → XL → Free.
     *
     * @return Collection<int, ProductVariant>
     */
    public function quickAddVariants(): Collection
    {
        $color = $this->defaultColor();

        return $this->variants
            ->where('color', $color)
            ->sortBy(fn (ProductVariant $variant): int|false => array_search($variant->size, ProductVariant::SIZES, true))
            ->values();
    }

    /**
     * Còn ít nhất 1 biến thể có hàng. Cần nạp sẵn quan hệ variants.
     */
    public function isInStock(): bool
    {
        return $this->variants->contains(fn (ProductVariant $variant): bool => $variant->stock > 0);
    }

    /**
     * Giá khách thực trả: giá sale nếu đang giảm, ngược lại là giá gốc. Gọi: $product->final_price.
     */
    protected function finalPrice(): Attribute
    {
        return Attribute::get(fn (): int => $this->is_on_sale ? $this->sale_price : $this->price);
    }

    protected function isOnSale(): Attribute
    {
        return Attribute::get(fn (): bool => $this->sale_price !== null && $this->sale_price < $this->price);
    }

    protected function discountPercent(): Attribute
    {
        return Attribute::get(fn (): int => discount_percent($this->price, $this->sale_price));
    }

    protected function isNew(): Attribute
    {
        return Attribute::get(
            fn (): bool => $this->created_at !== null
                && $this->created_at->gte(now()->subDays(self::NEW_ARRIVAL_DAYS))
        );
    }

    protected function thumbnailUrl(): Attribute
    {
        return Attribute::get(fn (): string => image_url($this->thumbnail));
    }
}
