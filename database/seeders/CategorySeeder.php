<?php

namespace Database\Seeders;

use App\Models\Category;
use Database\Seeders\Support\SeedImage;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * 8 danh mục gốc, mỗi danh mục có danh mục con.
     *
     * Slug viết tay thay vì để tự sinh: Str::slug('Váy/Đầm') bỏ dấu "/" thành "vaydam",
     * trong khi URL mong muốn là /danh-muc/vay-dam.
     *
     * @var array<string, array{name: string, children: array<string, string>}>
     */
    private const CATEGORIES = [
        'ao' => [
            'name' => 'Áo',
            'children' => ['ao-so-mi' => 'Áo sơ mi', 'ao-thun' => 'Áo thun', 'ao-kieu' => 'Áo kiểu', 'ao-len' => 'Áo len'],
        ],
        'vay-dam' => [
            'name' => 'Váy/Đầm',
            'children' => ['dam-du-tiec' => 'Đầm dự tiệc', 'dam-cong-so' => 'Đầm công sở', 'dam-dao-pho' => 'Đầm dạo phố', 'dam-maxi' => 'Đầm maxi'],
        ],
        'quan' => [
            'name' => 'Quần',
            'children' => ['quan-jeans' => 'Quần jeans', 'quan-tay' => 'Quần tây', 'quan-short' => 'Quần short'],
        ],
        'chan-vay' => [
            'name' => 'Chân váy',
            'children' => ['chan-vay-midi' => 'Chân váy midi', 'chan-vay-ngan' => 'Chân váy ngắn'],
        ],
        'set-do' => [
            'name' => 'Set đồ',
            'children' => ['set-cong-so' => 'Set công sở', 'set-dao-pho' => 'Set dạo phố'],
        ],
        'ao-khoac' => [
            'name' => 'Áo khoác',
            'children' => ['blazer' => 'Blazer', 'cardigan' => 'Cardigan', 'ao-mang-to' => 'Áo măng tô'],
        ],
        'phu-kien' => [
            'name' => 'Phụ kiện',
            'children' => ['tui-xach' => 'Túi xách', 'kep-toc-khan' => 'Kẹp tóc & khăn', 'trang-suc' => 'Trang sức'],
        ],
        'do-ngu' => [
            'name' => 'Đồ ngủ',
            'children' => ['pijama' => 'Pijama', 'vay-ngu' => 'Váy ngủ'],
        ],
    ];

    public function run(): void
    {
        $rootOrder = 1;

        foreach (self::CATEGORIES as $rootSlug => $root) {
            $parent = Category::create([
                'name' => $root['name'],
                'slug' => $rootSlug,
                'image' => SeedImage::category($rootSlug),
                'sort_order' => $rootOrder++,
            ]);

            $childOrder = 1;

            foreach ($root['children'] as $childSlug => $childName) {
                // Tạo qua quan hệ children() nên Laravel tự điền parent_id = id của danh mục cha
                $parent->children()->create([
                    'name' => $childName,
                    'slug' => $childSlug,
                    'image' => SeedImage::category($childSlug),
                    'sort_order' => $childOrder++,
                ]);
            }
        }
    }
}
