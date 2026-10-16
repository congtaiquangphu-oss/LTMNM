{{--
    Đoạn JS nhỏ chạy NGAY trong <head>, trước khi trang hiện ra · [TV2]
    1. Thêm class "js-motion" để CSS ẩn sẵn các phần tử sẽ "hiện dần" khi cuộn (tránh nháy nội dung).
       CSS KHÔNG tự ẩn gì cả: nếu JS hoặc CDN lỗi thì sau 3 giây class bị gỡ, nội dung vẫn hiện đủ.
    2. Preloader chỉ chạy ở lần đầu vào trang trong mỗi phiên (sessionStorage), tối đa 1,2 giây,
       bỏ qua hoàn toàn nếu người dùng bật chế độ giảm chuyển động.
    3. Kèm partial view-transition-guard: bắt lỗi vô hại khi trình duyệt bỏ hiệu ứng chuyển trang. · GĐ4
--}}
@include('partials.view-transition-guard')
<script>
    (function () {
        var root = document.documentElement;
        var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        // has-js: trình duyệt có chạy JavaScript (không bao giờ bị gỡ), dùng để ẩn các nút chỉ cần khi không có JS
        root.classList.add('has-js', 'js-motion');
        if (reduceMotion) {
            root.classList.add('reduced-motion');
        }
        setTimeout(function () {
            if (!window.bloomieMotionReady) {
                root.classList.remove('js-motion');
            }
        }, 3000);

        var firstVisit = false;
        try {
            firstVisit = !sessionStorage.getItem('bloomie:visited');
            sessionStorage.setItem('bloomie:visited', '1');
        } catch (error) {
            firstVisit = false;
        }

        window.bloomiePreloader = firstVisit && !reduceMotion;
        if (window.bloomiePreloader) {
            root.classList.add('is-preloading');
            setTimeout(function () {
                root.classList.remove('is-preloading');
                window.bloomiePreloader = false;
                document.dispatchEvent(new Event('bloomie:preloader-done'));
            }, 1200);
        }
    })();
</script>
