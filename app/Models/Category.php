<?php

namespace App\Models;

use App\Models\Concerns\HasSlug;
use Database\Factories\CategoryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Category extends Model
{
    /** @use HasFactory<CategoryFactory> */
    use HasFactory, HasSlug;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'slug',
        'parent_id',
        'image',
        'sort_order',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    /**
     * Danh mục cha (quan hệ tự tham chiếu: bảng categories trỏ về chính nó).
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order')->orderBy('name');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * Sản phẩm của các danh mục CON, đi xuyên qua bảng trung gian categories:
     * categories (cha) 1-n categories (con) 1-n products. Dùng để đếm sản phẩm của danh mục gốc. · [TV2]
     */
    public function childProducts(): HasManyThrough
    {
        return $this->hasManyThrough(Product::class, Category::class, 'parent_id', 'category_id');
    }

    /**
     * Danh mục gốc (không có cha), dùng cho menu và trang chủ.
     */
    public function scopeRoots(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    public function scopeOrdered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('name');
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    /**
     * Id của chính danh mục này cộng id các danh mục con trực tiếp.
     *
     * Hệ thống chỉ cho 2 cấp (cha > con) nên chỉ cần lấy 1 tầng con.
     * Nếu sau này cho nhiều cấp hơn thì phải lấy đệ quy.
     *
     * @return list<int>
     */
    public function selfAndChildrenIds(): array
    {
        $childIds = $this->relationLoaded('children')
            ? $this->children->pluck('id')->all()
            : $this->children()->pluck('id')->all();

        return [$this->id, ...$childIds];
    }

    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): string => image_url($this->image));
    }
}
