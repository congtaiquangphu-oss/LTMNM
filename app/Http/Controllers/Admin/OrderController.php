<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateOrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Quản lý đơn hàng: lọc, xem chi tiết, chuyển trạng thái đúng luồng, xác nhận thanh toán, in hóa đơn. · [TV4]
 */
class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders) {}

    public function index(Request $request): View
    {
        // valid(): giữ lại tham số hợp lệ, giá trị lạ (?from=abc) bị bỏ qua thay vì báo lỗi
        $filters = Validator::make($request->query(), [
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'payment' => ['nullable', Rule::enum(PaymentMethod::class)],
            'code' => ['nullable', 'string', 'max:20'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ])->valid();

        $orders = Order::query()
            ->with('user')
            ->withCount('items')
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['payment'] ?? null, fn (Builder $query, string $payment) => $query->where('payment_method', $payment))
            ->when($filters['code'] ?? null, fn (Builder $query, string $code) => $query->where('code', 'like', '%'.$this->escapeLike(Str::upper(trim($code))).'%'))
            // So sánh khoảng (>= 00:00:00, <= 23:59:59) thay cho whereDate(): DATE(created_at) bọc cột trong hàm
            // làm MySQL không dùng được index của created_at
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        // Số đơn từng trạng thái cho các tab: 1 truy vấn GROUP BY thay vì 5 truy vấn COUNT
        $counts = Order::query()
            ->toBase()
            ->selectRaw('status, COUNT(*) AS orders_count')
            ->groupBy('status')
            ->pluck('orders_count', 'status')
            ->map(fn ($count): int => (int) $count);

        return view('admin.orders.index', [
            'orders' => $orders,
            'counts' => $counts,
            'filters' => $filters,
        ]);
    }

    public function show(Order $order): View
    {
        $order->load(['items.variant.product', 'user', 'coupon']);

        return view('admin.orders.show', ['order' => $order]);
    }

    public function updateStatus(UpdateOrderStatusRequest $request, Order $order): RedirectResponse
    {
        $order = $this->orders->changeStatus($order, $request->nextStatus(), $request->validated('cancelled_reason'));

        return back()->with('success', "Đơn {$order->code} đã chuyển sang “{$order->status->label()}”.");
    }

    public function markPaid(Order $order): RedirectResponse
    {
        $this->orders->markPaid($order);

        return back()->with('success', "Đã xác nhận đơn {$order->code} đã thanh toán.");
    }

    /**
     * Trang in hóa đơn riêng (không có menu quản trị), định dạng in bằng CSS @media print.
     */
    public function print(Order $order): View
    {
        $order->load(['items', 'user', 'coupon']);

        return view('admin.orders.print', ['order' => $order]);
    }

    private function escapeLike(string $value): string
    {
        return str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $value);
    }
}
