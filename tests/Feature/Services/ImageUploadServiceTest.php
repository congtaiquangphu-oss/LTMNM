<?php

namespace Tests\Feature\Services;

use App\Services\ImageUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Lưu và xóa ảnh admin tải lên; không bao giờ đụng ảnh picsum hay ảnh mẫu của nhóm. · [TV4]
 */
class ImageUploadServiceTest extends TestCase
{
    public function test_stores_upload_under_directory_with_random_name(): void
    {
        Storage::fake('public');

        $path = app(ImageUploadService::class)->store(UploadedFile::fake()->image('ao-cua-toi.png', 600, 800), 'products');

        $this->assertStringStartsWith('products/', $path);
        $this->assertStringNotContainsString('ao-cua-toi', $path);
        Storage::disk('public')->assertExists($path);
    }

    /**
     * @return array<string, array{string|null, bool}>
     */
    public static function storedPaths(): array
    {
        return [
            'ảnh admin tải lên' => ['products/abc.webp', true],
            'ảnh picsum' => ['https://picsum.photos/seed/x/600/800', false],
            'ảnh mẫu trong public/images' => ['images/seed/products/ao/01.jpg', false],
            'không có ảnh' => [null, false],
        ];
    }

    #[DataProvider('storedPaths')]
    public function test_recognises_which_paths_were_uploaded_by_admin(?string $path, bool $expected): void
    {
        $isUploaded = app(ImageUploadService::class)->isUploaded($path);

        $this->assertSame($expected, $isUploaded);
    }

    public function test_deletes_only_uploaded_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/old.jpg', 'ảnh');
        Storage::disk('public')->put('images/seed/products/keep.jpg', 'ảnh mẫu');

        app(ImageUploadService::class)->delete(['products/old.jpg', 'images/seed/products/keep.jpg', 'https://picsum.photos/x', null]);

        Storage::disk('public')->assertMissing('products/old.jpg');
        Storage::disk('public')->assertExists('images/seed/products/keep.jpg');
    }
}
