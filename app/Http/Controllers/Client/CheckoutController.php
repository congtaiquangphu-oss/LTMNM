<?php

namespace App\Http\Controllers\Client;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\CheckoutRequest;
use App\Models\Order;
use App\Services\CartService;
use App\Services\OrderService;
use App\Services\VietQrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Thanh toán và trang đặt hàng thành công. Cần đăng nhập (middleware auth ở route). · [TV3]
 */
class CheckoutController extends Controller
{
    public function index(Request $request, CartService $cart): View|RedirectResponse
    {
        $summary = $cart->summary();

        if ($summary['lines']->isEmpty()) {
            return redirect()->route('cart.index')
                ->with('info', 'Giỏ hàng đang trống, bạn chọn vài món xinh rồi quay lại thanh toán nhé.');
        }

        return view('client.checkout.index', [
            'cart' => $summary,
            'user' => $request->user(),
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }

    public function store(CheckoutRequest $request, OrderService $orders): RedirectResponse
    {
        // Lỗi hết hàng, mã hết lượt... là ValidationException: Laravel tự quay lại trang thanh toán kèm thông báo
        $order = $orders->place($request->user(), $request->validated());

        return redirect()->route('checkout.success', $order)
            ->with('success', "Đặt hàng thành công! Bloomie đã nhận đơn {$order->code}.");
    }

    /**
     * Quyền xem (đúng chủ đơn) do OrderPolicy::view kiểm tra ở route: ->can('view', 'order').
     */
    public function success(Order $order, VietQrService $vietQr): View
    {
        $order->load(['items', 'coupon']);

        return view('client.checkout.success', [
            'order' => $order,
            'qrUrl' => $vietQr->isNeededFor($order) ? $vietQr->imageUrl($order) : null,
            'bank' => $vietQr->bankInfo(),
        ]);
    }
}
