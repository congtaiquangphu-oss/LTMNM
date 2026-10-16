<?php

namespace App\Models;

use Database\Factories\ProductVariantFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory;

    /**
     * Thứ tự size chuẩn, khớp với ENUM của cột size.
     */
    public const SIZES = ['S', 'M', 'L', 'XL', 'Free'];

    /**
     * Tồn kho dưới ngưỡng này bị coi là sắp hết hàng (thẻ thống kê dashboard: stock < 5).
     */
    public const LOW_STOCK_THRESHOLD = 5;

    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'product_id',
        'size',
        'color',
        'color_hex',
        'sku',
        'stock',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'stock' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function scopeInStock(Builder $query): void
    {
        $query->where('stock', '>', 0);
    }

    /**
     * Biến thể có tồn kho dưới ngưỡng, tính cả biến thể đã hết (stock = 0).
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->where('stock', '<', self::LOW_STOCK_THRESHOLD);
    }

    /**
     * Sắp xếp S → M → L → XL → Free. Nếu ORDER BY size theo chữ cái sẽ ra L, M, S, XL.
     * Dùng CASE thay cho hàm FIELD() (chỉ MySQL có) để chạy được cả SQLite khi chạy test.
     */
    public function scopeOrderBySize(Builder $query): void
    {
        $query->orderByRaw("CASE size WHEN 'S' THEN 1 WHEN 'M' THEN 2 WHEN 'L' THEN 3 WHEN 'XL' THEN 4 ELSE 5 END");
    }

    /**
     * Còn hàng nhưng ít (1 đến 4 sản phẩm): hiện dòng "Chỉ còn 3 sản phẩm" ở trang chi tiết.
     */
    public function isRunningLow(): bool
    {
        return $this->stock > 0 && $this->stock < self::LOW_STOCK_THRESHOLD;
    }

    public function isOutOfStock(): bool
    {
        return $this->stock <= 0;
    }

    /**
     * Nhãn ngắn gọn, VD "M / Hồng phấn".
     */
    protected function label(): Attribute
    {
        return Attribute::get(fn (): string => "{$this->size} / {$this->color}");
    }
}
