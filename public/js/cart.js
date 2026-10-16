/**
 * BLOOMIE · cart.js · Giỏ hàng AJAX, drawer, mã giảm giá, hiệu ứng bay vào giỏ · [TV3]
 *
 * Định nghĩa Bloomie.cart.add() mà product.js (TV2) gọi khi bấm "Thêm vào giỏ" hoặc size nhanh trên thẻ sản phẩm.
 * Mọi thay đổi gửi tới API của CartController. Server trả { message, count, total, html }, trong đó html là phần giỏ
 * đã render sẵn bằng Blade cho đúng nơi đang hiển thị: drawer, trang /gio-hang hay cột tóm tắt ở /thanh-toan
 * (thuộc tính data-cart-view của khung chứa). JS không tự tính tiền, chỉ thay HTML.
 *
 * 1. Hàng đợi: các thao tác giỏ gửi lần lượt, không chồng lên nhau
 * 2. Hiển thị: thay HTML, giữ focus bàn phím, thanh miễn phí giao hàng chạy mượt
 * 3. Drawer: bấm biểu tượng giỏ thì mở, nội dung tải khi mở lần đầu
 * 4. Thêm vào giỏ: ảnh bay theo đường cong vào icon giỏ, icon nảy, số đếm tăng, drawer mở
 * 5. Sửa số lượng (nút +/- và ô nhập), xóa dòng
 * 6. Mã giảm giá: áp dụng, bỏ mã
 * 7. Nút sao chép (số tài khoản, mã đơn ở trang đặt hàng thành công)
 */
(() => {
    'use strict';

    const Bloomie = (window.Bloomie = window.Bloomie || {});
    const routes = readRoutes();
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const drawerElement = document.querySelector('[data-cart-drawer]');
    const drawerContent = drawerElement?.querySelector('[data-cart-content]');
    const statusRegion = document.querySelector('[data-cart-status]');
    const QUANTITY_DEBOUNCE_MS = 450;

    // Đường dẫn API do layout in ra từ tên route (thẻ <script id="bloomie-routes">), JS không viết cứng URL
    function readRoutes() {
        try {
            return JSON.parse(document.getElementById('bloomie-routes')?.textContent ?? '{}');
        } catch {
            return {};
        }
    }

    if (!routes.cart) {
        return;
    }

    /* ================================================================ 1. Hàng đợi */
    // VÌ SAO: bấm "+" 3 lần thật nhanh sinh nhiều request; nếu chạy song song, phản hồi về sau có thể mang số liệu cũ
    // và ghi đè số liệu mới. Xếp hàng thì request sau chỉ chạy khi request trước đã xong.
    let queue = Promise.resolve();

    const enqueue = (task) => {
        const run = queue.then(task, task);
        queue = run.catch(() => {});

        return run;
    };

    const callApi = (url, { method = 'GET', data = null, view = 'drawer' } = {}) =>
        enqueue(() => Bloomie.fetchJson(url, { method, data, params: { view } }));

    const itemUrl = (variantId) => routes.cartItem.replace('__ID__', encodeURIComponent(variantId));
    const viewOf = (container) => container?.dataset.cartView ?? 'drawer';

    /* ================================================================ 2. Hiển thị */
    const announce = (message) => {
        if (!statusRegion || !message) {
            return;
        }

        // Xóa rồi ghi lại ở khung hình sau để trình đọc màn hình đọc cả khi câu giống lần trước
        statusRegion.textContent = '';
        requestAnimationFrame(() => {
            statusRegion.textContent = message;
        });
    };

    const updateCount = (count) => {
        const current = Number(document.querySelector('[data-site-header] [data-cart-count]')?.dataset.cartCount ?? -1);

        // Chỉ cho số nảy khi số thật sự đổi (áp mã giảm giá thì không đổi số)
        if (current !== count) {
            Bloomie.setCartCount(count);
        }
    };

    // Thay HTML làm mất nút đang được focus (VD nút "+"): ghi nhớ đang ở dòng nào, nút nào để focus lại
    const describeFocus = (container) => {
        const active = document.activeElement;

        if (!active || !container.contains(active)) {
            return null;
        }

        return {
            line: active.closest('[data-cart-line]')?.dataset.cartLine ?? null,
            control: ['data-cart-step', 'data-cart-qty', 'data-cart-remove', 'data-coupon-remove'].find((name) => active.hasAttribute(name)) ?? null,
            step: active.getAttribute('data-cart-step'),
        };
    };

    const restoreFocus = (container, focus) => {
        if (!focus) {
            return;
        }

        const scope = focus.line ? container.querySelector(`[data-cart-line="${focus.line}"]`) : container;
        let target = null;

        if (scope && focus.control === 'data-cart-step') {
            target = scope.querySelector(`[data-cart-step="${focus.step}"]:not(:disabled)`) ?? scope.querySelector('[data-cart-qty]');
        } else if (scope && focus.control) {
            target = scope.querySelector(`[${focus.control}]`);
        }

        // Dòng vừa bị xóa: đưa focus về phần tử bấm được đầu tiên của khung giỏ để người dùng bàn phím không bị "lạc"
        (target ?? container.querySelector('a[href], button:not(:disabled), input'))?.focus({ preventScroll: true });
    };

    // Thanh "miễn phí giao hàng": HTML mới có mức mới, đặt tạm mức cũ rồi chuyển sang mức mới để CSS transition chạy
    const animateFreeShipping = (container, oldProgress) => {
        const fill = container.querySelector('[data-free-ship-progress]');

        if (!fill || !oldProgress || prefersReducedMotion) {
            return;
        }

        const nextProgress = fill.style.getPropertyValue('--progress');
        fill.style.setProperty('--progress', oldProgress);
        requestAnimationFrame(() => requestAnimationFrame(() => fill.style.setProperty('--progress', nextProgress)));
    };

    const render = (container, html) => {
        const focus = describeFocus(container);
        const oldProgress = container.querySelector('[data-free-ship-progress]')?.style.getPropertyValue('--progress');

        container.innerHTML = html;
        container.dataset.loaded = 'true';
        delete container.dataset.stale;

        restoreFocus(container, focus);
        animateFreeShipping(container, oldProgress);
    };

    const applyPayload = (payload, container) => {
        if (container) {
            render(container, payload.html);
        }

        updateCount(payload.count);

        // Nơi khác cũng đang hiện giỏ (VD drawer khi đang ở trang /gio-hang) mang số liệu cũ: tải lại khi được mở
        document.querySelectorAll('[data-cart-content]').forEach((other) => {
            if (other !== container) {
                other.dataset.stale = 'true';
            }
        });

        announce(payload.message);
    };

    const refresh = async (container) => {
        try {
            applyPayload(await callApi(routes.cart, { view: viewOf(container) }), container);
        } catch (error) {
            Bloomie.toast(error.message, 'error');
        }
    };

    /* ================================================================ 3. Drawer */
    const drawer = drawerElement && window.bootstrap?.Offcanvas
        ? window.bootstrap.Offcanvas.getOrCreateInstance(drawerElement)
        : null;

    const loadDrawer = async () => {
        if (!drawerContent || (drawerContent.dataset.loaded === 'true' && drawerContent.dataset.stale !== 'true')) {
            return;
        }

        drawerContent.setAttribute('aria-busy', 'true');

        try {
            const payload = await callApi(routes.cart, { view: 'drawer' });
            render(drawerContent, payload.html);
            updateCount(payload.count);
        } catch (error) {
            const message = document.createElement('p');
            message.className = 'cart-drawer__error';
            message.textContent = error.message;
            drawerContent.replaceChildren(message);
        } finally {
            drawerContent.setAttribute('aria-busy', 'false');
        }
    };

    drawerElement?.addEventListener('show.bs.offcanvas', loadDrawer);

    // Biểu tượng giỏ trên header: mở drawer thay vì chuyển trang.
    // Đang ở trang giỏ hàng hoặc thanh toán thì đi theo link bình thường (giỏ đã hiện đầy đủ trên trang).
    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-cart-open]');
        const isCartOnPage = document.querySelector('[data-cart-view="page"], [data-cart-view="checkout"]');

        // Ctrl/Cmd/Shift + click: để trình duyệt mở trang giỏ ở tab mới như một link
        if (!trigger || !drawer || isCartOnPage || event.ctrlKey || event.metaKey || event.shiftKey) {
            return;
        }

        event.preventDefault();
        drawer.show();
    });

    /* ================================================================ 4. Thêm vào giỏ */
    const closeOpenModal = () => new Promise((resolve) => {
        const openModal = document.querySelector('.modal.show');
        const instance = openModal ? window.bootstrap?.Modal.getInstance(openModal) : null;

        if (!instance) {
            resolve();
            return;
        }

        openModal.addEventListener('hidden.bs.modal', () => resolve(), { once: true });
        instance.hide();
    });

    const bumpCartIcon = () => {
        document.querySelectorAll('[data-site-header] [data-cart-open]').forEach((icon) => {
            icon.classList.remove('is-bumping');
            void icon.offsetWidth; // ép trình duyệt tính lại để animation chạy lại từ đầu
            icon.classList.add('is-bumping');
        });
    };

    // Ảnh sản phẩm thu nhỏ bay vào biểu tượng giỏ. Chỉ animate transform và opacity để giữ 60 khung hình/giây.
    const flyToCart = (image) => {
        const header = document.querySelector('[data-site-header]');
        const target = header?.querySelector('[data-cart-open]');

        if (!image || !target || prefersReducedMotion || typeof window.gsap === 'undefined') {
            return Promise.resolve();
        }

        // Header đang ẩn do cuộn xuống: hiện lại để ảnh có chỗ bay vào
        header.classList.remove('is-hidden');

        const from = image.getBoundingClientRect();

        if (from.width === 0 || from.height === 0) {
            return Promise.resolve();
        }

        const to = target.getBoundingClientRect();
        const width = Math.min(160, from.width);
        const height = width * (from.height / from.width);
        const clone = document.createElement('img');

        clone.src = image.currentSrc || image.src;
        clone.alt = '';
        clone.className = 'cart-fly';
        clone.setAttribute('aria-hidden', 'true');
        Object.assign(clone.style, {
            width: `${width}px`,
            height: `${height}px`,
            left: `${from.left + (from.width - width) / 2}px`,
            top: `${from.top + (from.height - height) / 2}px`,
        });
        document.body.append(clone);

        const deltaX = to.left + to.width / 2 - (from.left + from.width / 2);
        const deltaY = to.top + to.height / 2 - (from.top + from.height / 2);

        return new Promise((resolve) => {
            // Trục dọc tăng tốc nhanh lúc đầu (power3.out), trục ngang tăng tốc về cuối (power1.in):
            // hai chuyển động lệch nhịp nên đường bay là một đường cong vồng lên rồi lượn vào giỏ
            window.gsap.timeline({
                onComplete: () => {
                    clone.remove();
                    resolve();
                },
            })
                .to(clone, { y: deltaY, duration: 0.8, ease: 'power3.out' }, 0)
                .to(clone, { x: deltaX, duration: 0.8, ease: 'power1.in' }, 0)
                .to(clone, { scale: 0.16, duration: 0.8, ease: 'power2.in' }, 0)
                .to(clone, { opacity: 0.3, duration: 0.2 }, 0.6);
        });
    };

    Bloomie.cart = {
        /**
         * Gọi từ product.js. Ném lỗi kèm câu tiếng Việt khi server từ chối (hết hàng, vượt tồn kho...),
         * product.js bắt lỗi và hiện toast.
         */
        add: async ({ variantId, quantity = 1, image = null } = {}) => {
            const payload = await callApi(routes.cart, {
                method: 'POST',
                data: { product_variant_id: variantId, quantity },
                view: 'drawer',
            });

            // Bắt đầu bay NGAY (lấy vị trí ảnh trước khi modal xem nhanh đóng), đồng thời đóng modal
            const flight = flyToCart(image);
            await closeOpenModal();
            await flight;

            // Ảnh "tới" giỏ rồi mới đổi số và nảy icon, sau đó drawer trượt ra với nội dung mới
            applyPayload(payload, drawerContent);
            bumpCartIcon();
            drawer?.show();

            return payload;
        },

        open: () => drawer?.show(),
    };

    /* ================================================================ 5. Số lượng và xóa dòng */
    const quantityTimers = new Map();

    // Gom các lần bấm "+/-" liên tiếp: chỉ gửi 1 request với số lượng cuối cùng sau 0,45 giây khách ngừng bấm
    const scheduleQuantity = (container, line, quantity) => {
        const variantId = line.dataset.cartLine;

        clearTimeout(quantityTimers.get(variantId));
        line.classList.add('is-updating');

        quantityTimers.set(variantId, setTimeout(async () => {
            quantityTimers.delete(variantId);

            try {
                const payload = await callApi(itemUrl(variantId), {
                    method: 'PATCH',
                    data: { quantity },
                    view: viewOf(container),
                });
                applyPayload(payload, container);
            } catch (error) {
                Bloomie.toast(error.message, 'error');
                // Lấy lại giỏ đúng từ server: số lượng cũ, tồn kho mới nhất
                refresh(container);
            }
        }, QUANTITY_DEBOUNCE_MS));
    };

    const removeLine = async (container, line) => {
        const variantId = line.dataset.cartLine;

        clearTimeout(quantityTimers.get(variantId));
        line.classList.add('is-removing');

        try {
            applyPayload(await callApi(itemUrl(variantId), { method: 'DELETE', view: viewOf(container) }), container);
        } catch (error) {
            line.classList.remove('is-removing');
            Bloomie.toast(error.message, 'error');
        }
    };

    document.addEventListener('click', (event) => {
        const stepButton = event.target.closest('[data-cart-step]');
        const removeButton = event.target.closest('[data-cart-remove]');
        const button = stepButton ?? removeButton;
        const container = button?.closest('[data-cart-content]');
        const line = button?.closest('[data-cart-line]');

        if (!container || !line) {
            return;
        }

        if (removeButton) {
            removeLine(container, line);
            return;
        }

        const input = line.querySelector('[data-cart-qty]');
        const max = Number(input.max) || 1;
        const next = Math.min(max, Math.max(1, Number(input.value || 1) + Number(stepButton.dataset.cartStep)));

        if (next === Number(input.value)) {
            return;
        }

        input.value = String(next);
        // Khóa/mở nút +/- ngay trên giao diện, không chờ server trả lời
        line.querySelector('[data-cart-step="-1"]').disabled = next <= 1;
        line.querySelector('[data-cart-step="1"]').disabled = next >= max;
        scheduleQuantity(container, line, next);
    });

    // Gõ số trực tiếp vào ô số lượng (sự kiện change chạy khi rời ô hoặc bấm Enter)
    document.addEventListener('change', (event) => {
        const input = event.target.closest('[data-cart-qty]');
        const container = input?.closest('[data-cart-content]');
        const line = input?.closest('[data-cart-line]');

        if (!container || !line) {
            return;
        }

        const max = Number(input.max) || 1;
        const typed = Math.round(Number(input.value));
        const next = Number.isFinite(typed) ? Math.min(max, Math.max(1, typed)) : 1;

        if (typed > max) {
            Bloomie.toast(`Sản phẩm này chỉ đặt được tối đa ${max} chiếc.`, 'warning');
        }

        input.value = String(next);
        scheduleQuantity(container, line, next);
    });

    /* ================================================================ 6. Mã giảm giá */
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-coupon-form]');

        if (!form) {
            return;
        }

        event.preventDefault();

        const container = form.closest('[data-cart-content]');
        const input = form.querySelector('input[name="coupon_code"]');
        const errorBox = form.querySelector('[data-coupon-error]');
        const button = form.querySelector('[type="submit"]');
        const code = input.value.trim();

        const showError = (message) => {
            errorBox.textContent = message;
            errorBox.hidden = false;
            input.classList.add('is-invalid');
            input.setAttribute('aria-invalid', 'true');
            input.focus();
        };

        if (!code) {
            showError('Bạn nhập mã giảm giá trước khi bấm Áp dụng nhé.');
            return;
        }

        Bloomie.setLoading(button, true);

        try {
            const payload = await callApi(routes.coupon, { method: 'POST', data: { coupon_code: code }, view: viewOf(container) });
            applyPayload(payload, container);
            Bloomie.toast(payload.message, 'success');
        } catch (error) {
            Bloomie.setLoading(button, false);
            showError(error.message);
        }
    });

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-coupon-remove]');
        const container = button?.closest('[data-cart-content]');

        if (!container) {
            return;
        }

        Bloomie.setLoading(button, true);

        try {
            applyPayload(await callApi(routes.coupon, { method: 'DELETE', view: viewOf(container) }), container);
        } catch (error) {
            Bloomie.setLoading(button, false);
            Bloomie.toast(error.message, 'error');
        }
    });

    /* ================================================================ 7. Nút sao chép */
    // navigator.clipboard chỉ có trên https hoặc localhost; trang chạy http://*.test thì dùng cách cũ execCommand
    const copyText = async (text) => {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(text);
            return;
        }

        const helper = document.createElement('textarea');
        helper.value = text;
        helper.setAttribute('readonly', '');
        helper.className = 'visually-hidden';
        document.body.append(helper);
        helper.select();
        const isCopied = document.execCommand('copy');
        helper.remove();

        if (!isCopied) {
            throw new Error('copy failed');
        }
    };

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-copy]');

        if (!button) {
            return;
        }

        try {
            await copyText(button.dataset.copy);
            Bloomie.toast(`Đã sao chép: ${button.dataset.copy}`, 'success');
        } catch {
            Bloomie.toast('Trình duyệt chưa cho sao chép tự động, bạn bôi đen rồi sao chép giúp Bloomie nhé.', 'warning');
        }
    });
})();
