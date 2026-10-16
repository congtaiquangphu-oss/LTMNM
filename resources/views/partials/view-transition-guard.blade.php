{{--
    Bắt lỗi vô hại của hiệu ứng chuyển trang (CSS View Transitions trong app.css). · [TV2, sửa ở GĐ4]
    Trình duyệt tự bỏ hiệu ứng khi khung nhìn đổi kích thước giữa chừng (xoay máy, thanh địa chỉ điện thoại co giãn)
    rồi báo "Transition was aborted" ra console vì không ai bắt lời hứa bị từ chối. Bỏ hiệu ứng là đúng, nên bắt lỗi
    đó cho console sạch. Phải là script chạy ngay trong head: sự kiện pagereveal xảy ra trước các file JS có defer.
    Dùng ở layouts.app (qua partials.motion-boot) và layouts.admin.
--}}
<script>
    window.addEventListener('pagereveal', function (event) {
        if (event.viewTransition) {
            event.viewTransition.ready.catch(function () {});
            event.viewTransition.finished.catch(function () {});
        }
    });
</script>
