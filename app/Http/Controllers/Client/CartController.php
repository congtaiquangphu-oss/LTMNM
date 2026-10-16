<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\AddToCartRequest;
use App\Http\Requests\Client\ApplyCouponRequest;
use App\Http\Requests\Client\UpdateCartItemRequest;
use App\Models\ProductVariant;
use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Trang giỏ hàng và API giỏ hàng cho cart.js. · [TV3]
 *
 * Mọi API trả về cùng một dạng: { message, count, total, html }. html là phần giỏ đã render sẵn bằng Blade
 * cho đúng nơi đang hiển thị (?view=drawer | page | checkout), nên định dạng tiền, ảnh, nút bấm chỉ viết
 * một lần trong Blade, JS chỉ việc thay HTML.
 */
class CartController extends Controller
{
    private const VIEWS = ['drawer', 'page', 'checkout'];

    public function __construct(private readonly CartService $cart) {}

    public function index(): View
    {
        return view('client.cart.index', ['cart' => $this->cart->summary()]);
    }

    public function show(Request $request): JsonResponse
    {
        return $this->respond($request);
    }

    public function store(AddToCartRequest $request): JsonResponse
    {
        $variant = ProductVariant::query()->with('product')->findOrFail($request->integer('product_variant_id'));

        $this->cart->add($variant, $request->integer('quantity'));

        return $this->respond(
            $request,
            "Đã thêm {$variant->product->name} ({$variant->label}) vào giỏ.",
            $variant->id,
        );
    }

    public function update(UpdateCartItemRequest $request, int $variant): JsonResponse
    {
        $productVariant = ProductVariant::query()->with('product')->find($variant);

        // Biến thể vừa bị admin xóa: bỏ khỏi giỏ thay vì báo lỗi 404 khó hiểu
        if ($productVariant === null) {
            $this->cart->remove($variant);

            return $this->respond($request, 'Sản phẩm đã ngừng bán nên Bloomie đã bỏ ra khỏi giỏ.');
        }

        $this->cart->update($productVariant, $request->integer('quantity'));

        return $this->respond($request);
    }

    public function destroy(Request $request, int $variant): JsonResponse
    {
        $this->cart->remove($variant);

        return $this->respond($request, 'Đã xóa sản phẩm khỏi giỏ.');
    }

    public function applyCoupon(ApplyCouponRequest $request): JsonResponse
    {
        $coupon = $this->cart->applyCoupon($request->string('coupon_code')->toString());

        return $this->respond($request, "Đã áp dụng mã {$coupon->code}.");
    }

    public function removeCoupon(Request $request): JsonResponse
    {
        $this->cart->removeCoupon();

        return $this->respond($request, 'Đã bỏ mã giảm giá.');
    }

    private function respond(Request $request, ?string $message = null, ?int $addedVariantId = null): JsonResponse
    {
        $view = in_array($request->query('view'), self::VIEWS, true) ? $request->query('view') : 'drawer';
        $cart = $this->cart->summary();

        return response()->json([
            'message' => $message,
            'count' => $cart['count'],
            'total' => $cart['total'],
            'html' => view('client.cart._content', [
                'cart' => $cart,
                'view' => $view,
                'addedVariantId' => $addedVariantId,
            ])->render(),
        ]);
    }
}
