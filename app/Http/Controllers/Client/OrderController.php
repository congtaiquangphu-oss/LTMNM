<?php

namespace App\Http\Controllers\Client;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Client\CancelOrderRequest;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\OrderService;
use App\Services\VietQrService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Đơn hàng của tôi: lịch sử (lọc theo trạng thái), chi tiết + timeline, tự hủy đơn. · [TV3]
 * Quyền xem và hủy (đúng chủ đơn, đơn còn "Chờ xác nhận") do OrderPolicy kiểm tra ở route.
 */
class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        // Giá trị lạ (?status=abc) thì tryFrom trả về null, coi như xem tất cả thay vì báo lỗi
        $status = OrderStatus::tryFrom((string) $request->query('status'));

        $orders = $user->orders()
            ->with('items')
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest()
            ->latest('id')
            ->paginate(8)
            ->withQueryString();

        // Số đơn theo từng trạng thái cho các tab lọc: 1 truy vấn GROUP BY thay vì 5 truy vấn COUNT
        $counts = $user->orders()
            ->toBase()
            ->selectRaw('status, COUNT(*) AS orders_count')
            ->groupBy('status')
            ->pluck('orders_count', 'status')
            ->map(fn ($count): int => (int) $count);

        return view('client.account.orders.index', [
            'orders' => $orders,
            'counts' => $counts,
            'currentStatus' => $status,
        ]);
    }

    public function show(Request $request, Order $order, VietQrService $vietQr): View
    {
        // variant có thể null nếu biến thể đã bị xóa; khi đó dòng hàng hiển thị bằng dữ liệu snapshot
        $order->load(['items.variant.product', 'coupon']);

        // Đơn hoàn thành: sản phẩm nào khách đã đánh giá thì hiện "Đã đánh giá" thay cho nút "Viết đánh giá"
        $reviewedProductIds = [];

        if ($order->status === OrderStatus::Completed) {
            $productIds = $order->items
                ->map(fn (OrderItem $item): ?int => $item->variant?->product_id)
                ->filter()
                ->unique();

            $reviewedProductIds = $request->user()->reviews()
                ->whereIn('product_id', $productIds)
                ->pluck('product_id')
                ->all();
        }

        return view('client.account.orders.show', [
            'order' => $order,
            'qrUrl' => $vietQr->isNeededFor($order) ? $vietQr->imageUrl($order) : null,
            'bank' => $vietQr->bankInfo(),
            'reviewedProductIds' => $reviewedProductIds,
            'cancelReasons' => CancelOrderRequest::REASONS,
        ]);
    }

    public function cancel(CancelOrderRequest $request, Order $order, OrderService $orders): RedirectResponse
    {
        $orders->cancel($order, $request->reasonText(), byCustomer: true);

        return redirect()->route('account.orders.show', $order)
            ->with('success', "Đã hủy đơn {$order->code}. Sản phẩm trong đơn đã được hoàn lại kho.");
    }
}
