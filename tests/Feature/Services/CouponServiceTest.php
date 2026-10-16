<?php

namespace Tests\Feature\Services;

use App\Models\Coupon;
use App\Services\CouponService;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Quy tắc mã giảm giá: lý do không dùng được, số tiền giảm, mô tả ngắn. · [TV3]
 * Các test API giỏ hàng và thanh toán chỉ giữ một trường hợp để chứng minh có gọi tới các quy tắc này.
 */
class CouponServiceTest extends TestCase
{
    use LazilyRefreshDatabase;

    /**
     * @return array<string, array{string, string}>
     */
    public static function unusableStates(): array
    {
        return [
            'mã đã tắt' => ['inactive', 'Mã giảm giá này đã ngừng áp dụng.'],
            'mã hết hạn' => ['expired', 'Mã giảm giá đã hết hạn từ ngày 14/10/2026.'],
            'mã hết lượt' => ['usedUp', 'Mã giảm giá đã hết lượt sử dụng.'],
        ];
    }

    #[DataProvider('unusableStates')]
    public function test_explains_why_coupon_cannot_be_used(string $state, string $expectedProblem): void
    {
        $this->travelTo('2026-10-15 10:00:00');
        $coupon = Coupon::factory()->{$state}()->make();

        $problem = app(CouponService::class)->problemWith($coupon, 1000000);

        $this->assertSame($expectedProblem, $problem);
    }

    public function test_explains_coupon_that_has_not_started_yet(): void
    {
        $this->travelTo('2026-10-15 10:00:00');
        $coupon = Coupon::factory()->make(['starts_at' => '2026-10-20 00:00:00']);

        $problem = app(CouponService::class)->problemWith($coupon, 1000000);

        $this->assertSame('Mã giảm giá chưa tới ngày áp dụng, bắt đầu từ 20/10/2026.', $problem);
    }

    public function test_explains_how_much_more_to_buy_below_minimum_order(): void
    {
        $coupon = Coupon::factory()->make(['min_order' => 599000]);

        $problem = app(CouponService::class)->problemWith($coupon, 300000);

        $this->assertSame('Đơn hàng cần tối thiểu 599.000₫ để dùng mã này, bạn mua thêm 299.000₫ nhé.', $problem);
    }

    public function test_usable_coupon_has_no_problem(): void
    {
        $coupon = Coupon::factory()->make(['min_order' => 300000]);

        $problem = app(CouponService::class)->problemWith($coupon, 300000);

        $this->assertNull($problem);
    }

    public function test_unknown_code_throws_validation_error(): void
    {
        try {
            app(CouponService::class)->findUsable('KHONGCOMA', 500000);
            $this->fail('Mã không tồn tại phải bị từ chối.');
        } catch (ValidationException $exception) {
            $this->assertSame(['coupon_code' => ['Mã giảm giá không tồn tại.']], $exception->errors());
        }
    }

    public function test_fixed_discount_never_exceeds_subtotal(): void
    {
        $coupon = Coupon::factory()->fixed(50000)->make();

        $discount = app(CouponService::class)->discountFor($coupon, 30000);

        $this->assertSame(30000, $discount);
    }

    public function test_describes_percent_coupon_with_cap_and_minimum(): void
    {
        $coupon = Coupon::factory()->make(['value' => 10, 'max_discount' => 100000, 'min_order' => 300000]);

        $description = app(CouponService::class)->describe($coupon);

        $this->assertSame('Giảm 10%, tối đa 100.000₫, đơn từ 300.000₫', $description);
    }
}
