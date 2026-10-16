<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Dữ liệu JSON của 1 sản phẩm trong khung gợi ý tìm kiếm. · [TV2]
 *
 * VÌ SAO dùng API Resource: chọn đúng các trường JS cần (tên, ảnh, giá đã định dạng, link),
 * không trả nguyên model ra ngoài làm lộ cột không cần thiết.
 *
 * @mixin Product
 */
class ProductSuggestionResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'name' => $this->name,
            'category' => $this->category->name,
            'url' => route('products.show', $this->resource),
            'image' => $this->thumbnail_url,
            'price' => format_vnd($this->final_price),
            'original_price' => $this->is_on_sale ? format_vnd($this->price) : null,
        ];
    }
}
