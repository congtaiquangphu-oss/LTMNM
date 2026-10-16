<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

/**
 * Quyền của KHÁCH HÀNG với đơn hàng. · [TV1]
 *
 * Laravel tự tìm policy này cho model Order theo quy ước tên (App\Models\Order → App\Policies\OrderPolicy),
 * nên không cần đăng ký thủ công. Dùng trong route: ->can('view', 'order'),
 * trong controller: $this->authorize('cancel', $order), trong Blade: @can('cancel', $order).
 *
 * Quản trị viên xem đơn qua khu vực /admin (đã có middleware admin), không đi qua policy này.
 */
class OrderPolicy
{
    /**
     * Khách chỉ xem được đơn của chính mình. Đổi mã đơn trên URL thành mã của người khác → 403.
     */
    public function view(User $user, Order $order): bool
    {
        // is() so sánh khóa ngoại user_id với id của $user mà không cần truy vấn thêm
        return $order->user()->is($user);
    }

    /**
     * Khách chỉ tự hủy được đơn của mình khi đơn còn "Chờ xác nhận".
     */
    public function cancel(User $user, Order $order): bool
    {
        return $order->user()->is($user) && $order->status->isCancellableByCustomer();
    }
}
