/**
 * BLOOMIE · wishlist.js · Bật/tắt sản phẩm yêu thích bằng AJAX · [TV3]
 *
 * Định nghĩa Bloomie.wishlist.toggle() mà product.js (TV2) gọi khi bấm trái tim (thẻ sản phẩm, trang chi tiết,
 * xem nhanh). Đổi trạng thái mọi trái tim của sản phẩm bằng Bloomie.setWishlistState() (có sẵn trong product.js).
 * Khách chưa đăng nhập: server trả 401, đưa tới trang đăng nhập kèm ?redirect= để đăng nhập xong quay lại đúng trang.
 */
(() => {
    'use strict';

    const Bloomie = (window.Bloomie = window.Bloomie || {});
    let routes = {};

    try {
        routes = JSON.parse(document.getElementById('bloomie-routes')?.textContent ?? '{}');
    } catch {
        routes = {};
    }

    if (!routes.wishlistToggle) {
        return;
    }

    // Đang chờ server trả lời thì bỏ qua cú bấm tiếp theo vào cùng sản phẩm (tránh bật rồi tắt ngay)
    const pending = new Set();

    // Ở trang /yeu-thich: bỏ tim thì thẻ mờ dần rồi biến mất khỏi lưới
    const removeFromWishlistPage = (productId) => {
        const page = document.querySelector('[data-wishlist-page]');

        if (!page) {
            return;
        }

        page.querySelectorAll(`[data-wishlist-toggle][data-product-id="${productId}"]`).forEach((button) => {
            const card = button.closest('.product-card');

            if (!card) {
                return;
            }

            card.classList.add('is-leaving');
            // Dự phòng khi tắt chuyển động: không có transitionend thì vẫn gỡ thẻ
            card.addEventListener('transitionend', () => card.remove(), { once: true });
            setTimeout(() => card.remove(), 600);
        });

        const total = page.querySelector('[data-wishlist-total]');
        const remaining = Math.max(0, Number(total?.textContent ?? 0) - 1);

        if (total) {
            total.textContent = String(remaining);
        }

        // Bỏ hết thì tải lại trang để hiện khối "Chưa có sản phẩm yêu thích"
        if (remaining === 0) {
            setTimeout(() => window.location.reload(), 650);
        }
    };

    Bloomie.wishlist = {
        toggle: async ({ productId }) => {
            if (pending.has(productId)) {
                return;
            }

            pending.add(productId);

            try {
                const url = routes.wishlistToggle.replace('__ID__', encodeURIComponent(productId));
                const payload = await Bloomie.fetchJson(url, { method: 'POST' });

                Bloomie.setWishlistState(productId, payload.active);
                Bloomie.toast(payload.message, 'success');

                if (!payload.active) {
                    removeFromWishlistPage(productId);
                }
            } catch (error) {
                if (error.status === 401) {
                    Bloomie.toast('Bạn đăng nhập để lưu sản phẩm yêu thích nhé.', 'info');
                    const back = encodeURIComponent(window.location.pathname + window.location.search);
                    setTimeout(() => window.location.assign(`${routes.login}?redirect=${back}`), 900);
                    return;
                }

                // Lỗi khác: product.js bắt và hiện toast
                throw error;
            } finally {
                pending.delete(productId);
            }
        },
    };
})();
