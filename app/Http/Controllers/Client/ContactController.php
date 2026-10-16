<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\ContactRequest;
use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\View\View;

/**
 * Trang liên hệ: tin nhắn lưu vào bảng contacts, admin xem ở /admin/contacts (GĐ5). · [TV2]
 */
class ContactController extends Controller
{
    public function create(): View
    {
        return view('client.contact');
    }

    public function store(ContactRequest $request): RedirectResponse
    {
        // Bỏ ô bẫy "website" (luôn rỗng) trước khi lưu: cột đó không có trong bảng
        Contact::create(Arr::except($request->validated(), ['website']));

        return redirect()->route('contact.create')
            ->with('success', 'Cảm ơn bạn! Bloomie sẽ phản hồi trong vòng 24 giờ làm việc.');
    }
}
