<?php

namespace App\Services;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * Ghi dữ liệu sản phẩm phía quản trị: thông tin, ảnh, biến thể. · [TV4]
 *
 * VÌ SAO tách khỏi controller: lưu 1 sản phẩm đụng tới 3 bảng (products, product_images, product_variants)
 * và cả ổ đĩa (file ảnh). Gom ở đây để chạy trong 1 transaction và dọn file khi có lỗi.
 */
class ProductAdminService
{
    public function __construct(private readonly ImageUploadService $images) {}

    /**
     * @param  array<string, mixed>  $data  các cột của bảng products
     * @param  list<array{id: int|null, size: string, color: string, color_hex: string, sku: string|null, stock: int}>  $variants
     * @param  list<UploadedFile>  $newImages
     */
    public function create(array $data, array $variants, array $newImages): Product
    {
        // Lưu file TRƯỚC transaction: transaction chỉ hoàn tác được CSDL, không hoàn tác được file trên ổ đĩa
        $storedPaths = $this->storeImages($newImages);

        try {
            return DB::transaction(function () use ($data, $variants, $storedPaths): Product {
                $product = Product::create($data);
                $this->syncVariants($product, $variants);
                $this->syncImages($product, [], $storedPaths);

                return $product;
            });
        } catch (Throwable $exception) {
            // CSDL đã rollback: xóa luôn file vừa lưu để không còn file "mồ côi" trong storage
            $this->images->delete($storedPaths);

            throw $exception;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  list<array{id: int|null, size: string, color: string, color_hex: string, sku: string|null, stock: int}>  $variants
     * @param  list<UploadedFile>  $newImages
     * @param  list<int>  $imageOrder  id ảnh cũ theo thứ tự admin vừa sắp xếp
     */
    public function update(Product $product, array $data, array $variants, array $newImages, array $imageOrder): Product
    {
        $storedPaths = $this->storeImages($newImages);

        try {
            DB::transaction(function () use ($product, $data, $variants, $storedPaths, $imageOrder): void {
                $product->update($data);
                $this->syncVariants($product, $variants);
                $this->syncImages($product, $imageOrder, $storedPaths);
            });
        } catch (Throwable $exception) {
            $this->images->delete($storedPaths);

            throw $exception;
        }

        return $product;
    }

    /**
     * Xóa sản phẩm và file ảnh của nó.
     * Khóa ngoại tự xử lý phần còn lại: ảnh, biến thể, đánh giá, yêu thích bị xóa theo (CASCADE);
     * dòng hàng của đơn cũ chỉ mất liên kết biến thể (SET NULL) nhưng vẫn đủ tên, giá nhờ dữ liệu snapshot.
     */
    public function delete(Product $product): void
    {
        $paths = $product->images()->pluck('path')->push($product->thumbnail)->all();

        $product->delete();

        // Chỉ xóa file SAU KHI xóa CSDL thành công
        $this->images->delete($paths);
    }

    public function deleteImage(ProductImage $image): void
    {
        $product = $image->product;

        DB::transaction(function () use ($image, $product): void {
            $image->delete();
            $this->refreshThumbnail($product);
        });

        $this->images->delete($image->path);
    }

    /**
     * Bật/tắt nhanh một cột true/false ở trang danh sách (đang bán, nổi bật). Trả về giá trị mới.
     */
    public function toggle(Product $product, string $field): bool
    {
        $product->{$field} = ! $product->{$field};
        $product->save();

        return $product->{$field};
    }

    /**
     * @param  list<UploadedFile>  $files
     * @return list<string>
     */
    private function storeImages(array $files): array
    {
        return array_map(fn (UploadedFile $file): string => $this->images->store($file, 'products'), $files);
    }

    /**
     * Đồng bộ biến thể với các dòng trong form: dòng có id thì cập nhật, dòng mới thì thêm,
     * dòng admin đã bấm xóa (không còn trong form) thì xóa.
     *
     * @param  list<array{id: int|null, size: string, color: string, color_hex: string, sku: string|null, stock: int}>  $rows
     */
    private function syncVariants(Product $product, array $rows): void
    {
        $existing = $product->variants()->get()->keyBy('id');
        $submittedIds = collect($rows)->pluck('id')->filter()->map(fn ($id): int => (int) $id)->all();

        // Xóa TRƯỚC khi sửa: admin xóa dòng "M / Hồng phấn" rồi đổi dòng khác thành "M / Hồng phấn" thì không bị
        // trùng ràng buộc unique(product_id, size, color) của bảng
        $product->variants()->whereKeyNot($submittedIds)->delete();

        foreach ($rows as $row) {
            $variant = filled($row['id']) ? $existing->get((int) $row['id']) : null;

            $attributes = [
                'size' => $row['size'],
                'color' => $row['color'],
                'color_hex' => $row['color_hex'],
                'stock' => (int) $row['stock'],
                'sku' => filled($row['sku']) ? $row['sku'] : $this->generateSku($product, $row['size'], $row['color'], $variant?->id),
            ];

            if ($variant !== null) {
                $variant->update($attributes);
            } else {
                $product->variants()->create($attributes);
            }
        }
    }

    /**
     * Sắp lại ảnh cũ theo thứ tự admin chọn, nối ảnh mới tải lên vào cuối, rồi cập nhật ảnh đại diện.
     *
     * @param  list<int>  $orderedIds
     * @param  list<string>  $newPaths
     */
    private function syncImages(Product $product, array $orderedIds, array $newPaths): void
    {
        $existing = $product->images()->get()->keyBy('id');
        $position = 0;

        // id lạ (không thuộc sản phẩm này, do sửa HTML) bị bỏ qua vì không có trong $existing
        foreach ($orderedIds as $id) {
            $image = $existing->pull($id);
            $image?->update(['sort_order' => $position++]);
        }

        // Ảnh cũ không có trong danh sách sắp xếp (VD trình duyệt tắt JS) giữ thứ tự cũ, đứng sau
        foreach ($existing as $image) {
            $image->update(['sort_order' => $position++]);
        }

        foreach ($newPaths as $path) {
            $product->images()->create(['path' => $path, 'sort_order' => $position++]);
        }

        $this->refreshThumbnail($product);
    }

    /**
     * products.thumbnail = ảnh đứng đầu. Lưu riêng để trang danh sách đọc ảnh đại diện mà không cần JOIN bảng ảnh.
     */
    private function refreshThumbnail(Product $product): void
    {
        $product->thumbnail = $product->images()->orderBy('sort_order')->orderBy('id')->value('path');
        $product->save();
    }

    /**
     * SKU khi admin để trống ô, cùng mẫu với dữ liệu mẫu: BL007-M-HONGPHAN. Hiếm khi trùng, trùng thì thêm -2, -3.
     */
    private function generateSku(Product $product, string $size, string $color, ?int $ignoreVariantId): string
    {
        $colorCode = Str::limit(Str::upper(Str::slug($color, '')), 24, '') ?: 'MAU';
        $base = sprintf('BL%03d-%s-%s', $product->id, Str::upper($size), $colorCode);
        $sku = $base;
        $suffix = 2;

        while (ProductVariant::query()
            ->where('sku', $sku)
            ->when($ignoreVariantId, fn ($query) => $query->whereKeyNot($ignoreVariantId))
            ->exists()) {
            $sku = "{$base}-{$suffix}";
            $suffix++;
        }

        return $sku;
    }
}
