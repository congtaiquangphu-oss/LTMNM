/**
 * BLOOMIE · product.js · Thẻ sản phẩm, xem nhanh, chọn màu/size, ảnh chi tiết · [TV2]
 * Nạp trên mọi trang khách; mỗi phần tự kiểm tra phần tử có tồn tại trước khi chạy.
 *
 * Hợp đồng với Giai đoạn 4 (TV3, cart.js):
 *   Bloomie.cart.add({ variantId, quantity, image, button })  trả về Promise, ném lỗi kèm câu tiếng Việt
 *   Bloomie.wishlist.toggle({ productId, button })           trả về Promise
 *   Bloomie.setWishlistState(productId, isActive)             (có sẵn ở file này) đổi mọi trái tim của sản phẩm
 * Khi chưa có các hàm trên, bấm nút chỉ hiện toast báo chức năng đang hoàn thiện.
 */
(() => {
    'use strict';

    const Bloomie = (window.Bloomie = window.Bloomie || {});

    /* ---------------------------------------------------------------- Thêm vào giỏ */
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-add-to-cart]');

        if (!button || button.disabled) {
            return;
        }

        event.preventDefault();

        // Nút trong khung chọn biến thể lấy id từ lựa chọn hiện tại; nút size nhanh có sẵn data-variant-id
        const picker = button.closest('[data-variant-picker]');
        const variantId = picker ? picker.dataset.selectedVariant : button.dataset.variantId;

        if (!variantId) {
            Bloomie.toast('Bạn chọn size giúp Bloomie nhé.', 'info');
            const sizeGroup = picker?.querySelector('[data-size-group]');
            sizeGroup?.classList.remove('is-attention');
            void sizeGroup?.offsetWidth; // ép trình duyệt tính lại để hiệu ứng rung chạy lại
            sizeGroup?.classList.add('is-attention');
            return;
        }

        if (typeof Bloomie.cart?.add !== 'function') {
            Bloomie.toast('Giỏ hàng đang được hoàn thiện, bạn quay lại sau ít ngày nhé.', 'info');
            return;
        }

        const quantity = Math.max(1, Number(picker?.querySelector('[data-qty-input]')?.value || 1));
        const image = button.closest('.product-card, .hotspot-card, .product-detail, .quick-view')?.querySelector('img');

        Bloomie.setLoading(button, true);

        try {
            await Bloomie.cart.add({ variantId: Number(variantId), quantity, image, button });
        } catch (error) {
            Bloomie.toast(error.message, 'error');
        } finally {
            Bloomie.setLoading(button, false);
        }
    });

    /* ---------------------------------------------------------------- Yêu thích */
    Bloomie.setWishlistState = (productId, isActive) => {
        document.querySelectorAll(`[data-wishlist-toggle][data-product-id="${productId}"]`).forEach((button) => {
            const label = button.getAttribute('aria-label') ?? '';
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
            button.setAttribute('aria-label', label.replace(/^(Thêm vào yêu thích|Bỏ khỏi yêu thích)/, isActive ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích'));
            button.querySelector('i').className = `bi ${isActive ? 'bi-heart-fill' : 'bi-heart'}`;
            button.classList.remove('is-bouncing');
            void button.offsetWidth;
            button.classList.add('is-bouncing');
        });
    };

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('[data-wishlist-toggle]');

        if (!button) {
            return;
        }

        event.preventDefault();

        if (typeof Bloomie.wishlist?.toggle !== 'function') {
            Bloomie.toast('Danh sách yêu thích đang được hoàn thiện, bạn quay lại sau nhé.', 'info');
            return;
        }

        try {
            await Bloomie.wishlist.toggle({ productId: Number(button.dataset.productId), button });
        } catch (error) {
            Bloomie.toast(error.message, 'error');
        }
    });

    /* ---------------------------------------------------------------- Xem nhanh (modal + fetch) */
    const quickViewModal = document.querySelector('[data-quick-view-modal]');

    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('[data-quick-view]');

        if (!trigger || !quickViewModal || !window.bootstrap) {
            return;
        }

        event.preventDefault();

        const body = quickViewModal.querySelector('[data-quick-view-body]');
        const modal = window.bootstrap.Modal.getOrCreateInstance(quickViewModal);

        // Khung xương tông hồng trong lúc chờ (không dùng spinner)
        body.innerHTML = `
            <div class="quick-view" aria-hidden="true">
                <div class="quick-view__gallery"><div class="skeleton quick-view__skeleton-image"></div></div>
                <div class="quick-view__info">
                    <div class="skeleton product-skeleton__line"></div>
                    <div class="skeleton product-skeleton__line product-skeleton__line--short"></div>
                    <div class="skeleton product-skeleton__line"></div>
                </div>
            </div>`;
        modal.show();

        try {
            const { html } = await Bloomie.fetchJson(trigger.dataset.quickView);
            // HTML do Blade dựng ở server, mọi dữ liệu đã được escape nên chèn trực tiếp được
            body.innerHTML = html;
            Bloomie.initPickers(body);
        } catch (error) {
            modal.hide();
            Bloomie.toast(error.message, 'error');
        }
    });

    /* ---------------------------------------------------------------- Chọn màu, size, số lượng */
    const initPicker = (picker) => {
        if (picker.dataset.ready === 'true') {
            return;
        }

        picker.dataset.ready = 'true';

        const variants = JSON.parse(picker.dataset.variants || '[]');
        const lowStock = Number(picker.dataset.lowStock || 5);
        const colorInputs = [...picker.querySelectorAll('[data-color-input]')];
        const sizeInputs = [...picker.querySelectorAll('[data-size-input]')];
        const stockNote = picker.querySelector('[data-stock-note]');
        const quantityInput = picker.querySelector('[data-qty-input]');
        const colorLabel = picker.querySelector('[data-selected-color]');
        const sizeLabel = picker.querySelector('[data-selected-size]');
        const findVariant = (color, size) => variants.find((variant) => variant.color === color && variant.size === size);

        const update = () => {
            const color = colorInputs.find((input) => input.checked)?.value ?? null;

            // Khóa và làm mờ size không có hoặc đã hết hàng ở màu đang chọn
            sizeInputs.forEach((input) => {
                const variant = findVariant(color, input.value);
                const isUnavailable = !variant || variant.stock < 1;
                const label = input.closest('label');

                input.disabled = isUnavailable;
                label.classList.toggle('is-sold-out', isUnavailable);
                label.title = !variant ? 'Màu này không có size ' + input.value : (variant.stock < 1 ? 'Hết hàng' : '');

                if (isUnavailable && input.checked) {
                    input.checked = false;
                }
            });

            const size = sizeInputs.find((input) => input.checked)?.value ?? null;
            const variant = size ? findVariant(color, size) : null;

            colorLabel.textContent = color ?? '';
            sizeLabel.textContent = size ?? 'Chưa chọn';
            picker.dataset.selectedVariant = variant ? String(variant.id) : '';

            if (variant && variant.stock < lowStock) {
                stockNote.textContent = `Chỉ còn ${variant.stock} sản phẩm`;
                stockNote.className = 'stock-note stock-note--low';
            } else if (variant) {
                stockNote.textContent = 'Còn hàng';
                stockNote.className = 'stock-note stock-note--in';
            } else if (sizeInputs.length && sizeInputs.every((input) => input.disabled)) {
                stockNote.textContent = 'Màu này tạm hết hàng, bạn chọn màu khác nhé';
                stockNote.className = 'stock-note stock-note--low';
            } else {
                stockNote.textContent = '';
                stockNote.className = 'stock-note';
            }

            // Không cho chọn số lượng vượt tồn kho của biến thể (tối đa 10 mỗi lần thêm)
            if (quantityInput) {
                const max = variant ? Math.min(variant.stock, 10) : 10;
                quantityInput.max = String(max);

                if (Number(quantityInput.value) > max) {
                    quantityInput.value = String(max);
                }
            }
        };

        picker.addEventListener('change', update);
        update();
    };

    Bloomie.initPickers = (scope = document) => scope.querySelectorAll('[data-variant-picker]').forEach(initPicker);
    Bloomie.initPickers();

    document.addEventListener('click', (event) => {
        const stepButton = event.target.closest('[data-qty-minus], [data-qty-plus]');

        if (!stepButton) {
            return;
        }

        const input = stepButton.closest('[data-qty]').querySelector('[data-qty-input]');
        const step = stepButton.hasAttribute('data-qty-plus') ? 1 : -1;
        const next = Math.min(Number(input.max || 10), Math.max(1, Number(input.value || 1) + step));

        input.value = String(next);
    });

    /* ---------------------------------------------------------------- Ảnh trang chi tiết */
    // Phóng to theo vị trí chuột: chỉ máy có chuột (điện thoại không có hover nên bỏ qua)
    if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
        document.querySelectorAll('[data-zoom]').forEach((figure) => {
            const image = figure.querySelector('img');

            figure.addEventListener('mousemove', (event) => {
                const rect = figure.getBoundingClientRect();
                const x = ((event.clientX - rect.left) / rect.width) * 100;
                const y = ((event.clientY - rect.top) / rect.height) * 100;
                image.style.transformOrigin = `${x}% ${y}%`;
            });
            figure.addEventListener('mouseenter', () => figure.classList.add('is-zooming'));
            figure.addEventListener('mouseleave', () => figure.classList.remove('is-zooming'));
        });
    }

    // Điện thoại: ảnh vuốt ngang (CSS scroll-snap), chấm tròn bên dưới theo ảnh đang xem
    const galleryTrack = document.querySelector('[data-gallery-track]');
    const galleryDots = document.querySelectorAll('[data-gallery-dots] span');

    if (galleryTrack && galleryDots.length) {
        galleryTrack.addEventListener('scroll', () => {
            const index = Math.round(galleryTrack.scrollLeft / galleryTrack.clientWidth);
            galleryDots.forEach((dot, dotIndex) => dot.classList.toggle('is-active', dotIndex === index));
        }, { passive: true });
    }
})();
