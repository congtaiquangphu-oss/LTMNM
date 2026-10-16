<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Tự sinh slug (đoạn URL thân thiện) từ cột name khi lưu, nếu slug đang để trống.
 * VD: "Áo sơ mi lụa cổ nơ" → "ao-so-mi-lua-co-no"; nếu trùng thì thêm -2, -3...
 *
 * Laravel tự gọi hàm bootHasSlug() khi model dùng trait này khởi động
 * (quy ước "boot" + tên trait), nên Category và Product chỉ cần "use HasSlug".
 */
trait HasSlug
{
    public static function bootHasSlug(): void
    {
        static::saving(function (self $model): void {
            if (blank($model->slug)) {
                $model->slug = static::generateUniqueSlug($model->name, $model->getKey());
            }
        });
    }

    /**
     * Tạo slug chưa tồn tại trong bảng; $ignoreId là bản ghi đang sửa (không tính trùng với chính nó).
     */
    public static function generateUniqueSlug(string $value, int|string|null $ignoreId = null): string
    {
        $baseSlug = Str::slug($value) ?: Str::lower(Str::random(8));
        $slug = $baseSlug;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $baseSlug.'-'.$suffix++;
        }

        return $slug;
    }
}
