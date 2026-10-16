<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Lưu và xóa ảnh do quản trị viên tải lên (sản phẩm, danh mục). · [TV4]
 *
 * Ảnh upload nằm ở storage/app/public/{thư mục}, hiển thị qua public/storage (lệnh php artisan storage:link).
 * Cột ảnh trong CSDL còn có 2 kiểu khác KHÔNG được xóa: URL picsum (https://...) và ảnh mẫu của nhóm
 * trong public/images/seed (bắt đầu bằng "images/"), vì chúng không phải file admin tải lên.
 */
class ImageUploadService
{
    public const DISK = 'public';

    /**
     * Trả về đường dẫn tương đối để lưu CSDL, VD "products/Xq2...k9.webp".
     *
     * VÌ SAO an toàn: store() tự đặt tên ngẫu nhiên 40 ký tự và lấy đuôi file theo NỘI DUNG file (MIME thật),
     * không dùng tên gốc khách đặt (có thể chứa ../ hoặc đuôi .php giả dạng ảnh).
     */
    public function store(UploadedFile $file, string $directory): string
    {
        return $file->store($directory, self::DISK);
    }

    public function isUploaded(?string $path): bool
    {
        return filled($path)
            && ! str_starts_with($path, 'http://')
            && ! str_starts_with($path, 'https://')
            && ! str_starts_with($path, 'images/');
    }

    /**
     * Xóa các file admin đã tải lên; đường dẫn picsum hay ảnh mẫu được bỏ qua.
     *
     * @param  iterable<string|null>|string|null  $paths
     */
    public function delete(iterable|string|null $paths): void
    {
        $uploaded = collect(is_iterable($paths) ? $paths : [$paths])
            ->filter(fn (?string $path): bool => $this->isUploaded($path))
            ->unique()
            ->values()
            ->all();

        if ($uploaded !== []) {
            Storage::disk(self::DISK)->delete($uploaded);
        }
    }
}
