<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Giỏ hàng lưu trong session. · [TV3]
 *
 * Session CHỈ lưu [product_variant_id => số lượng] và mã giảm giá đang áp dụng.
 * VÌ SAO không lưu giá, tên, ảnh vào session: giá có thể đã đổi (admin sửa giá, hết đợt sale) và không bao giờ
 * được tin dữ liệu phía khách gửi lên, nên mỗi lần hiển thị đều đọc lại giá, tồn kho từ CSDL; tiền luôn do server tính.
 *
 * VÌ SAO dùng session thay vì bảng carts: khách chưa đăng nhập vẫn mua được, khách bỏ giỏ thì không để lại
 * dữ liệu rác trong CSDL. Lúc đăng nhập Laravel chỉ đổi ID session (regenerate), dữ liệu giỏ được giữ nguyên.
 */
class CartService
{
    private const ITEMS_KEY = 'cart';

    private const COUPON_KEY = 'cart_coupon';

    public function __construct(
        private readonly Session $session,
        private readonly CouponService $coupons,
    ) {}

    /**
     * Nội dung thô của giỏ: [product_variant_id => số lượng].
     *
     * @return array<int, int>
     */
    public function items(): array
    {
        $items = [];

        foreach ((array) $this->session->get(self::ITEMS_KEY, []) as $variantId => $quantity) {
            if ((int) $variantId > 0 && (int) $quantity > 0) {
                $items[(int) $variantId] = (int) $quantity;
            }
        }

        return $items;
    }

    /**
     * Tổng số sản phẩm (cộng dồn số lượng) cho con số trên biểu tượng giỏ.
     * Chỉ đọc session, không truy vấn CSDL, nên gọi ở mọi trang (View Composer của layout) vẫn nhẹ.
     */
    public function count(): int
    {
        return array_sum($this->items());
    }

    public function couponCode(): ?string
    {
        $code = $this->session->get(self::COUPON_KEY);

        return is_string($code) && $code !== '' ? $code : null;
    }

    /**
     * Thêm biến thể vào giỏ, cộng dồn nếu biến thể đã có trong giỏ.
     *
     * @throws ValidationException sản phẩm ngừng bán, hết hàng hoặc vượt tồn kho
     */
    public function add(ProductVariant $variant, int $quantity): void
    {
        $items = $this->items();
        $inCart = $items[$variant->id] ?? 0;

        $this->ensureCanBuy($variant, $inCart + $quantity, $inCart);

        $items[$variant->id] = $inCart + $quantity;
        $this->saveItems($items);
    }

    /**
     * Đặt lại số lượng của một dòng trong giỏ.
     *
     * @throws ValidationException
     */
    public function update(ProductVariant $variant, int $quantity): void
    {
        $items = $this->items();

        if (! array_key_exists($variant->id, $items)) {
            throw ValidationException::withMessages([
                'quantity' => 'Sản phẩm này không còn trong giỏ, bạn tải lại trang giúp Bloomie nhé.',
            ]);
        }

        $this->ensureCanBuy($variant, $quantity);

        $items[$variant->id] = $quantity;
        $this->saveItems($items);
    }

    /**
     * Nhận id (không nhận model) để xóa được cả biến thể đã bị admin xóa khỏi CSDL.
     */
    public function remove(int $variantId): void
    {
        $items = $this->items();
        unset($items[$variantId]);

        $this->saveItems($items);
    }

    /**
     * Xóa sạch giỏ và mã giảm giá, gọi sau khi đặt hàng thành công.
     */
    public function clear(): void
    {
        $this->session->forget([self::ITEMS_KEY, self::COUPON_KEY]);
    }

    /**
     * @throws ValidationException giỏ trống hoặc mã không dùng được
     */
    public function applyCoupon(string $code): Coupon
    {
        $cart = $this->summary();

        if ($cart['lines']->isEmpty()) {
            throw ValidationException::withMessages([
                CouponService::ERROR_KEY => 'Giỏ hàng đang trống, bạn chọn sản phẩm trước rồi áp mã nhé.',
            ]);
        }

        // Lưu MÃ chứ không lưu số tiền giảm: tiền giảm được tính lại mỗi lần theo tạm tính mới nhất
        $coupon = $this->coupons->findUsable($code, $cart['subtotal']);
        $this->session->put(self::COUPON_KEY, $coupon->code);

        return $coupon;
    }

    public function removeCoupon(): void
    {
        $this->session->forget(self::COUPON_KEY);
    }

    /**
     * Phí giao hàng tính trên tiền hàng SAU khi trừ giảm giá: từ ngưỡng 499.000₫ trở lên thì miễn phí.
     */
    public function shippingFeeFor(int $amountAfterDiscount): int
    {
        return $amountAfterDiscount >= (int) config('shop.free_ship_threshold')
            ? 0
            : (int) config('shop.shipping_fee');
    }

    /**
     * Số lượng tối đa khách được đặt cho một biến thể: không vượt tồn kho, không vượt giới hạn mỗi đơn.
     */
    public function maxQuantityFor(ProductVariant $variant): int
    {
        return max(0, min($variant->stock, (int) config('shop.max_quantity_per_item')));
    }

    /**
     * Toàn bộ giỏ tính từ dữ liệu mới nhất trong CSDL: từng dòng, tạm tính, giảm giá, phí giao hàng, tổng tiền.
     *
     * Đồng thời "dọn" giỏ: bỏ sản phẩm đã ngừng bán hoặc hết hàng, giảm số lượng vượt tồn kho, bỏ mã giảm giá
     * không còn hợp lệ. Mỗi thay đổi có một câu trong notices để khách biết vì sao giỏ khác đi.
     *
     * @return array{lines: Collection<int, array{variant: ProductVariant, product: Product, quantity: int, unit_price: int, line_total: int, max_quantity: int}>, count: int, subtotal: int, coupon: Coupon|null, coupon_label: string|null, discount: int, shipping_fee: int, total: int, free_shipping_remaining: int, free_shipping_progress: float, notices: list<string>}
     */
    public function summary(): array
    {
        $items = $this->items();
        $hasChanged = false;
        $notices = [];
        $lines = collect();

        // with('product'): cả giỏ chỉ tốn 2 truy vấn (biến thể + sản phẩm), dù giỏ có bao nhiêu dòng
        $variants = ProductVariant::query()
            ->with('product')
            ->whereKey(array_keys($items))
            ->get()
            ->keyBy('id');

        foreach ($items as $variantId => $quantity) {
            $variant = $variants->get($variantId);

            if ($variant === null || ! $variant->product->is_active) {
                $notices[] = $variant === null
                    ? 'Một sản phẩm trong giỏ đã ngừng bán nên Bloomie đã bỏ ra khỏi giỏ.'
                    : "{$variant->product->name} đã ngừng bán nên Bloomie đã bỏ ra khỏi giỏ.";
                unset($items[$variantId]);
                $hasChanged = true;

                continue;
            }

            if ($variant->isOutOfStock()) {
                $notices[] = "{$variant->product->name} ({$variant->label}) vừa hết hàng nên Bloomie đã bỏ ra khỏi giỏ.";
                unset($items[$variantId]);
                $hasChanged = true;

                continue;
            }

            $maxQuantity = $this->maxQuantityFor($variant);

            if ($quantity > $maxQuantity) {
                $notices[] = "{$variant->product->name} ({$variant->label}) chỉ còn đặt được {$maxQuantity} chiếc nên số lượng trong giỏ đã được giảm về {$maxQuantity}.";
                $quantity = $maxQuantity;
                $items[$variantId] = $quantity;
                $hasChanged = true;
            }

            $unitPrice = $variant->product->final_price;

            $lines->push([
                'variant' => $variant,
                'product' => $variant->product,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'line_total' => $unitPrice * $quantity,
                'max_quantity' => $maxQuantity,
            ]);
        }

        if ($hasChanged) {
            $this->saveItems($items);
        }

        $subtotal = (int) $lines->sum('line_total');
        [$coupon, $discount, $couponNotice] = $this->resolveCoupon($subtotal, $lines->isNotEmpty());

        if ($couponNotice !== null) {
            $notices[] = $couponNotice;
        }

        $amountAfterDiscount = $subtotal - $discount;
        $shippingFee = $lines->isEmpty() ? 0 : $this->shippingFeeFor($amountAfterDiscount);
        $threshold = (int) config('shop.free_ship_threshold');

        return [
            'lines' => $lines,
            'count' => (int) $lines->sum('quantity'),
            'subtotal' => $subtotal,
            'coupon' => $coupon,
            'coupon_label' => $coupon ? $this->coupons->describe($coupon) : null,
            'discount' => $discount,
            'shipping_fee' => $shippingFee,
            'total' => $amountAfterDiscount + $shippingFee,
            'free_shipping_remaining' => max(0, $threshold - $amountAfterDiscount),
            'free_shipping_progress' => $threshold > 0 ? min(1, $amountAfterDiscount / $threshold) : 1.0,
            'notices' => $notices,
        ];
    }

    /**
     * Kiểm tra lại mã đang lưu theo tạm tính hiện tại. Mã hết hiệu lực (khách bớt hàng xuống dưới mức tối thiểu,
     * mã hết hạn, hết lượt...) thì bỏ khỏi session và trả về câu thông báo.
     *
     * @return array{0: Coupon|null, 1: int, 2: string|null}
     */
    private function resolveCoupon(int $subtotal, bool $hasLines): array
    {
        $code = $this->couponCode();

        if ($code === null) {
            return [null, 0, null];
        }

        if (! $hasLines) {
            $this->removeCoupon();

            return [null, 0, null];
        }

        $coupon = Coupon::query()->where('code', $code)->first();
        $problem = $this->coupons->problemWith($coupon, $subtotal);

        if ($coupon === null || $problem !== null) {
            $this->removeCoupon();

            return [null, 0, "Mã {$code} không còn áp dụng được. {$problem}"];
        }

        return [$coupon, $this->coupons->discountFor($coupon, $subtotal), null];
    }

    /**
     * Kiểm tra trước khi đổi số lượng trong giỏ. Đây mới là kiểm tra "mềm" để báo lỗi sớm cho khách;
     * kiểm tra quyết định nằm ở OrderService::place() (khóa dòng tồn kho trong transaction).
     *
     * @throws ValidationException
     */
    private function ensureCanBuy(ProductVariant $variant, int $quantity, int $inCart = 0): void
    {
        $variant->loadMissing('product');
        $name = "{$variant->product->name} ({$variant->label})";
        $limit = (int) config('shop.max_quantity_per_item');
        $alreadyInCart = $inCart > 0 ? ", giỏ của bạn đã có {$inCart}" : '';

        $message = match (true) {
            ! $variant->product->is_active => 'Sản phẩm này đã ngừng bán.',
            $variant->isOutOfStock() => "{$name} vừa hết hàng.",
            $quantity > $variant->stock => "{$name} chỉ còn {$variant->stock} sản phẩm{$alreadyInCart}.",
            $quantity > $limit => "Mỗi sản phẩm chỉ mua tối đa {$limit} chiếc trong một đơn{$alreadyInCart}.",
            default => null,
        };

        if ($message !== null) {
            throw ValidationException::withMessages(['quantity' => $message]);
        }
    }

    /**
     * @param  array<int, int>  $items
     */
    private function saveItems(array $items): void
    {
        // Giỏ trống thì bỏ luôn mã giảm giá, lần sau thêm hàng khách áp mã lại từ đầu
        if ($items === []) {
            $this->clear();

            return;
        }

        $this->session->put(self::ITEMS_KEY, $items);
    }
}
