{{--
    Nút xóa dùng chung của trang quản trị · [TV4]
    Form POST kèm lệnh giả lập method DELETE (HTML chỉ gửi được GET, POST) và thuộc tính data-confirm:
    app.js hiện hộp xác nhận trước khi gửi, bấm "Xóa" mới thật sự gửi form.
    Biến: $action (URL xóa), $confirm (câu hỏi), tùy chọn $label (chữ cho trình đọc màn hình), $title (tiêu đề hộp).
--}}
<form method="POST" action="{{ $action }}" class="admin-inline-form" data-confirm="{{ $confirm }}" data-confirm-title="{{ $title ?? 'Xóa dữ liệu' }}" data-confirm-button="Xóa">
    @csrf
    @method('DELETE')
    <button type="submit" class="admin-icon-btn admin-icon-btn--danger" aria-label="{{ $label ?? 'Xóa' }}" title="{{ $label ?? 'Xóa' }}">
        <i class="bi bi-trash3" aria-hidden="true"></i>
    </button>
</form>
