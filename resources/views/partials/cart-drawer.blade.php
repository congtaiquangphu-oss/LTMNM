{{--
    Giỏ hàng dạng drawer trượt từ phải (offcanvas của Bootstrap: tự khóa cuộn trang, giữ focus bên trong, đóng bằng Esc). · [TV3]

    VÌ SAO nội dung KHÔNG render sẵn ở mọi trang: render giỏ cần truy vấn CSDL (giá, tồn kho) trong khi phần lớn
    lượt xem trang khách không mở giỏ. cart.js tải nội dung bằng fetch khi mở lần đầu, hoặc nhận HTML mới ngay trong
    phản hồi của thao tác thêm vào giỏ.
    data-lenis-prevent: cuộn chuột trong drawer là cuộn danh sách sản phẩm, Lenis không chặn để cuộn cả trang.
--}}
<aside class="offcanvas offcanvas-end cart-drawer" tabindex="-1" id="cartDrawer" aria-labelledby="cartDrawerTitle" data-cart-drawer data-lenis-prevent>
    <div class="offcanvas-header cart-drawer__header">
        <h2 class="offcanvas-title cart-drawer__title" id="cartDrawerTitle">
            Giỏ hàng <span class="cart-drawer__count" data-cart-count="{{ $cartCount }}">{{ $cartCount }}</span>
        </h2>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Đóng giỏ hàng"></button>
    </div>

    <div class="offcanvas-body cart-drawer__body" data-cart-content data-cart-view="drawer">
        <div class="cart-drawer__loading" aria-hidden="true">
            @for ($i = 0; $i < 3; $i++)
                <div class="cart-skeleton">
                    <span class="skeleton cart-skeleton__image"></span>
                    <span class="cart-skeleton__lines">
                        <span class="skeleton cart-skeleton__line"></span>
                        <span class="skeleton cart-skeleton__line cart-skeleton__line--short"></span>
                    </span>
                </div>
            @endfor
        </div>
    </div>
</aside>

{{-- Vùng đọc to cho trình đọc màn hình ("Đã xóa sản phẩm khỏi giỏ"), không hiện ra màn hình.
     Đặt NGOÀI drawer: drawer đóng thì bị ẩn hoàn toàn, thông báo bên trong sẽ không được đọc (VD ở trang /gio-hang). --}}
<p class="visually-hidden" role="status" aria-live="polite" data-cart-status></p>
