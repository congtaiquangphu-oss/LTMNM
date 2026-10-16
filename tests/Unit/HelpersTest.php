<?php

namespace Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Hàm định dạng tiền và phần trăm giảm giá trong app/helpers.php (GĐ0). · [TV1]
 * composer.json nạp sẵn app/helpers.php ("autoload.files"), nên unit test gọi được mà không cần khởi động Laravel.
 */
class HelpersTest extends TestCase
{
    /**
     * @return array<string, array{int|float|string|null, string}>
     */
    public static function amounts(): array
    {
        return [
            'giá thường' => [350000, '350.000₫'],
            'trên một triệu' => [1250000, '1.250.000₫'],
            'chuỗi số đọc từ cột DECIMAL' => ['549000', '549.000₫'],
            'không đồng' => [0, '0₫'],
            'giá trị null' => [null, '0₫'],
        ];
    }

    #[DataProvider('amounts')]
    public function test_format_vnd_uses_dot_separator_and_dong_sign(int|float|string|null $amount, string $expected): void
    {
        $this->assertSame($expected, format_vnd($amount));
    }

    public function test_format_vnd_can_omit_the_dong_sign(): void
    {
        $this->assertSame('350.000', format_vnd(350000, withSymbol: false));
    }

    /**
     * @return array<string, array{int, int|null, int}>
     */
    public static function discounts(): array
    {
        return [
            'giảm 690.000₫ còn 490.000₫ làm tròn 29%' => [690000, 490000, 29],
            'không có giá sale' => [500000, null, 0],
            'giá sale cao hơn giá gốc' => [500000, 600000, 0],
            'giá gốc bằng 0' => [0, 0, 0],
        ];
    }

    #[DataProvider('discounts')]
    public function test_discount_percent_is_rounded_and_never_negative(int $price, ?int $salePrice, int $expected): void
    {
        $this->assertSame($expected, discount_percent($price, $salePrice));
    }
}
