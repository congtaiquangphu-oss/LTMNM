<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Quản lý mã giảm giá (Route::resource, không có trang show). · [TV4]
 */
class CouponController extends Controller
{
    public function index(): View
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->withCount('orders')->latest('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.coupons.create', ['coupon' => new Coupon(['is_active' => true, 'min_order' => 0])]);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::create($request->couponData());

        return redirect()->route('admin.coupons.index')->with('success', "Đã tạo mã {$coupon->code}.");
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.edit', ['coupon' => $coupon]);
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->couponData());

        return redirect()->route('admin.coupons.index')->with('success', "Đã cập nhật mã {$coupon->code}.");
    }

    /**
     * Đơn cũ đã dùng mã vẫn giữ nguyên số tiền được giảm (cột discount); khóa ngoại coupon_id chuyển thành NULL.
     */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return redirect()->route('admin.coupons.index')->with('success', "Đã xóa mã {$coupon->code}.");
    }
}
