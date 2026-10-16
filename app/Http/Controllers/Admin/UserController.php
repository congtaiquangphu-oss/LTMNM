<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Quản lý khách hàng: danh sách, tìm kiếm, lịch sử mua, khóa/mở tài khoản. · [TV4]
 * Tài khoản bị khóa bị đăng xuất ở request kế tiếp nhờ middleware EnsureUserIsActive (GĐ2).
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $filters = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'locked'])],
        ])->valid();

        $users = User::customers()
            ->withCount('orders')
            // Tổng chi tiêu = tổng tiền các đơn HOÀN THÀNH (truy vấn con SUM, không nạp từng đơn)
            ->withSum(['orders as total_spent' => fn (Builder $order) => $order->where('status', OrderStatus::Completed)], 'total')
            ->when($filters['q'] ?? null, function (Builder $query, string $keyword): void {
                $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword).'%';
                $query->where(fn (Builder $inner) => $inner
                    ->where('name', 'like', $pattern)
                    ->orWhere('email', 'like', $pattern)
                    ->orWhere('phone', 'like', $pattern));
            })
            ->when(($filters['status'] ?? null) === 'active', fn (Builder $query) => $query->where('is_active', true))
            ->when(($filters['status'] ?? null) === 'locked', fn (Builder $query) => $query->where('is_active', false))
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users, 'filters' => $filters]);
    }

    public function show(User $user): View
    {
        $orders = $user->orders()->withCount('items')->latest()->latest('id')->paginate(10);

        // Số đơn theo từng trạng thái của khách này, 1 truy vấn GROUP BY
        $countsByStatus = $user->orders()
            ->toBase()
            ->selectRaw('status, COUNT(*) AS orders_count')
            ->groupBy('status')
            ->pluck('orders_count', 'status')
            ->map(fn ($count): int => (int) $count);

        return view('admin.users.show', [
            'user' => $user,
            'orders' => $orders,
            'countsByStatus' => $countsByStatus,
            'totalSpent' => (int) $user->orders()->completed()->sum('total'),
        ]);
    }

    public function toggle(User $user): RedirectResponse
    {
        // Tài khoản quản trị không khóa ở đây, tránh admin lỡ tay tự khóa chính mình và mất quyền vào trang quản trị
        if ($user->isAdmin()) {
            return back()->with('error', 'Không khóa tài khoản quản trị viên tại trang này.');
        }

        $user->is_active = ! $user->is_active;
        $user->save();

        return back()->with('success', $user->is_active
            ? "Đã mở khóa tài khoản {$user->name}."
            : "Đã khóa tài khoản {$user->name}. Khách sẽ bị đăng xuất ở lần tải trang kế tiếp.");
    }
}
