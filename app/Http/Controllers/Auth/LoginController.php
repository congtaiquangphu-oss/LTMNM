<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Đăng nhập, đăng xuất. · [TV1]
 */
class LoginController extends Controller
{
    public function create(Request $request): View
    {
        // GĐ4 · TV3: /dang-nhap?redirect=/san-pham/dam-lua (khách bấm trái tim hay "viết đánh giá" khi chưa đăng nhập).
        // Ghi vào url.intended để đăng nhập xong redirect()->intended() đưa khách về đúng trang đang xem.
        // Chỉ nhận đường dẫn nội bộ bắt đầu bằng "/" (không nhận "//" hay "http"), chặn lỗi open redirect:
        // kẻ xấu không thể gửi link đăng nhập Bloomie thật mà đăng nhập xong lại chuyển sang trang giả mạo.
        $redirect = $request->query('redirect');

        if (is_string($redirect) && str_starts_with($redirect, '/') && ! str_starts_with($redirect, '//')) {
            $request->session()->put('url.intended', url($redirect));
        }

        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        // Cấp session ID mới ngay sau khi đăng nhập. Nếu kẻ xấu đã cài sẵn một session ID cho nạn nhân
        // (tấn công session fixation) thì ID đó trở nên vô dụng.
        // Auth::attempt() của Laravel 13 cũng tự làm việc này bên trong (SessionGuard::updateSession);
        // vẫn gọi tường minh ở đây để người đọc code thấy rõ biện pháp bảo mật, không phụ thuộc chi tiết của framework. · GĐ6
        $request->session()->regenerate();

        $user = $request->user();
        $defaultPage = $user->isAdmin() ? route('admin.dashboard') : route('home');

        // intended(): quay lại trang khách định vào trước khi bị bắt đăng nhập (VD /thanh-toan)
        return redirect()->intended($defaultPage)
            ->with('success', "Chào mừng {$user->name} quay lại Bloomie!");
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        // Xóa sạch dữ liệu session cũ và tạo CSRF token mới cho phiên khách vãng lai
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Bạn đã đăng xuất. Hẹn gặp lại!');
    }
}
