<?php

namespace Database\Seeders\Support;

/**
 * Chọn ảnh cho dữ liệu mẫu: ưu tiên ảnh thật nhóm đặt trong public/images/seed/,
 * không có thì dùng ảnh ngẫu nhiên của picsum.photos để giao diện vẫn đầy đủ.
 *
 * Cách đặt ảnh thật (định dạng jpg, jpeg, png hoặc webp):
 *  - Danh mục:  public/images/seed/categories/{slug-danh-muc}.jpg       VD vay-dam.jpg
 *  - Sản phẩm, cách 1 (đúng từng sản phẩm):
 *               public/images/seed/products/{slug-san-pham}-1.jpg, -2.jpg ...
 *  - Sản phẩm, cách 2 (nhanh, theo danh mục gốc, ảnh được chia xoay vòng):
 *               public/images/seed/products/{slug-danh-muc-goc}/bat-ky-ten-gi.jpg  VD products/ao/01.jpg
 */
final class SeedImage
{
    private const BASE_DIRECTORY = 'images/seed';

    private const IMAGE_EXTENSIONS = '(jpe?g|png|webp)';

    /**
     * Vị trí ảnh kế tiếp trong mỗi thư mục danh mục, để các sản phẩm cùng danh mục không trùng ảnh.
     *
     * @var array<string, int>
     */
    private static array $poolCursor = [];

    public static function category(string $slug): string
    {
        $pattern = '/^'.preg_quote($slug, '/').'\.'.self::IMAGE_EXTENSIONS.'$/i';

        return self::findFiles('categories', $pattern)[0]
            ?? "https://picsum.photos/seed/bloomie-{$slug}/800/1000";
    }

    /**
     * @return list<string> đường dẫn ảnh (tính từ thư mục public) hoặc URL picsum
     */
    public static function product(string $productSlug, string $rootCategorySlug, int $count): array
    {
        $exactPattern = '/^'.preg_quote($productSlug, '/').'-\d+\.'.self::IMAGE_EXTENSIONS.'$/i';
        $exactImages = self::findFiles('products', $exactPattern);

        if ($exactImages !== []) {
            return $exactImages;
        }

        $pool = self::findFiles('products/'.$rootCategorySlug, '/\.'.self::IMAGE_EXTENSIONS.'$/i');

        if ($pool !== []) {
            $start = self::$poolCursor[$rootCategorySlug] ?? 0;
            self::$poolCursor[$rootCategorySlug] = $start + $count;

            return array_map(
                fn (int $offset): string => $pool[($start + $offset) % count($pool)],
                range(0, $count - 1),
            );
        }

        return array_map(
            fn (int $number): string => "https://picsum.photos/seed/{$productSlug}-{$number}/600/800",
            range(1, $count),
        );
    }

    /**
     * @return list<string> các file khớp mẫu, sắp xếp tự nhiên (ảnh -2 đứng trước ảnh -10)
     */
    private static function findFiles(string $directory, string $pattern): array
    {
        $absoluteDirectory = public_path(self::BASE_DIRECTORY.'/'.$directory);

        if (! is_dir($absoluteDirectory)) {
            return [];
        }

        $files = array_filter(
            scandir($absoluteDirectory),
            fn (string $file): bool => preg_match($pattern, $file) === 1,
        );
        natcasesort($files);

        return array_values(array_map(
            fn (string $file): string => self::BASE_DIRECTORY.'/'.$directory.'/'.$file,
            $files,
        ));
    }
}
