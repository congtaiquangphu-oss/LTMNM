<?php

namespace Tests\Feature\Http\Controllers\Client;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Trang tĩnh: giới thiệu, hướng dẫn chọn size, liên hệ (GĐ3). · [TV2]
 * Layout khách đọc bảng categories để dựng menu, nên test vẫn cần CSDL đã tạo bảng.
 */
class PageControllerTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function staticPages(): array
    {
        return [
            'giới thiệu' => ['pages.about', 'Về Bloomie'],
            'hướng dẫn chọn size' => ['pages.size-guide', 'Hướng dẫn chọn size'],
            'liên hệ' => ['contact.create', 'Liên hệ'],
        ];
    }

    /**
     * Mỗi trang có thẻ <title> riêng (SEO), dạng "Tên trang | Bloomie".
     */
    #[DataProvider('staticPages')]
    public function test_static_page_renders_with_its_own_title(string $routeName, string $title): void
    {
        $response = $this->get(route($routeName));

        $response->assertOk()->assertSee("{$title} | ".config('shop.name'));
    }

    public function test_size_guide_prints_measurements_from_shop_config(): void
    {
        $response = $this->get(route('pages.size-guide'));

        $response->assertOk()->assertSeeInOrder(['80 – 84', '84 – 88', '88 – 92', '92 – 97']);
    }
}
