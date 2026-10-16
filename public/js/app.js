/**
 * BLOOMIE · app.js · Lõi JavaScript dùng chung cho mọi trang (khách và quản trị) · [TV1]
 *
 * Cung cấp đối tượng toàn cục window.Bloomie cho các file JS khác (cart.js, search.js, filters.js...):
 *   Bloomie.fetchJson(url, { method, data, params })  gọi route Laravel trả JSON, luôn gửi X-CSRF-TOKEN
 *   Bloomie.toast(message, type)                      thông báo góc dưới, tự tắt sau 3 giây
 *   Bloomie.setLoading(button, true|false)            trạng thái "đang xử lý", chặn bấm 2 lần
 *   Bloomie.confirm({ title, message, confirmText })  hộp xác nhận, trả về Promise<boolean>
 *   Bloomie.setCartCount(number)                      cập nhật số trên biểu tượng giỏ hàng
 * Tự động: hiện flash message từ session, hỏi lại với form có data-confirm, chặn gửi form 2 lần,
 * nút ẩn/hiện mật khẩu, đóng x-alert, form đăng ký bản tin ở footer.
 *
 * JavaScript thuần (ES6+), không jQuery, không cần build.
 */
(() => {
    'use strict';

    const Bloomie = (window.Bloomie = window.Bloomie || {});
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    /* ---------------------------------------------------------------- Toast */
    const TOAST_ICONS = {
        success: 'bi-check-circle',
        error: 'bi-exclamation-octagon',
        warning: 'bi-exclamation-triangle',
        info: 'bi-info-circle',
    };

    const getToastStack = () => {
        let stack = document.querySelector('[data-toast-stack]');

        if (!stack) {
            stack = document.createElement('div');
            stack.className = 'toast-stack';
            stack.dataset.toastStack = '';
            stack.setAttribute('aria-live', 'polite');
            document.body.append(stack);
        }

        return stack;
    };

    Bloomie.toast = (message, type = 'success', duration = 3000) => {
        const toast = document.createElement('div');
        toast.className = `bloom-toast bloom-toast--${type}`;
        toast.setAttribute('role', type === 'error' ? 'alert' : 'status');
        toast.style.setProperty('--toast-duration', `${duration}ms`);
        toast.innerHTML = `
            <i class="bi ${TOAST_ICONS[type] ?? TOAST_ICONS.info} bloom-toast__icon" aria-hidden="true"></i>
            <p class="bloom-toast__message"></p>
            <button type="button" class="bloom-toast__close" aria-label="Đóng thông báo"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
            <span class="bloom-toast__progress" aria-hidden="true"></span>`;

        // Gán bằng textContent (KHÔNG dùng innerHTML) để nội dung thông báo không thể chèn mã HTML/JS (chống XSS)
        toast.querySelector('.bloom-toast__message').textContent = message;

        let closed = false;
        const close = () => {
            if (closed) {
                return;
            }
            closed = true;
            toast.classList.remove('is-visible');
            setTimeout(() => toast.remove(), 450);
        };

        toast.querySelector('.bloom-toast__close').addEventListener('click', close);
        // Thanh đếm ngược (CSS) chạy hết thì đóng; rê chuột vào toast thì thanh dừng lại nên toast chưa đóng
        toast.querySelector('.bloom-toast__progress').addEventListener('animationend', close);
        // Dự phòng khi trình duyệt tắt animation: tự đóng sau thời gian chờ nếu không đang rê chuột
        setTimeout(function closeIfIdle() {
            if (toast.matches(':hover')) {
                setTimeout(closeIfIdle, 1000);
                return;
            }
            close();
        }, duration + 1500);

        getToastStack().append(toast);
        // Đợi 2 khung hình để trình duyệt vẽ trạng thái ẩn trước, rồi mới thêm class để có hiệu ứng trượt lên
        requestAnimationFrame(() => requestAnimationFrame(() => toast.classList.add('is-visible')));

        return toast;
    };

    /* ---------------------------------------------------------------- Gọi API JSON */
    Bloomie.errorMessage = (status, payload = {}) => {
        if (status === 422 && payload.errors) {
            return Object.values(payload.errors)[0][0];
        }

        const messages = {
            401: 'Bạn cần đăng nhập để tiếp tục.',
            403: 'Bạn không có quyền thực hiện thao tác này.',
            404: 'Không tìm thấy dữ liệu yêu cầu.',
            419: 'Phiên làm việc đã hết hạn. Bạn hãy tải lại trang rồi thử lại nhé.',
            429: 'Bạn thao tác hơi nhanh, vui lòng thử lại sau ít phút.',
        };

        // Ưu tiên câu tiếng Việt do server gửi (VD "Tài khoản đã bị khóa"), bỏ qua câu mặc định tiếng Anh của Laravel
        const serverMessage = payload.message;
        const isDefaultEnglish = ['Unauthenticated.', 'This action is unauthorized.', 'Server Error', 'Not Found'].includes(serverMessage);

        if (serverMessage && !isDefaultEnglish && status !== 419) {
            return serverMessage;
        }

        return messages[status] ?? 'Đã có lỗi xảy ra, vui lòng thử lại.';
    };

    // signal: AbortController.signal để hủy request cũ khi khách gõ tiếp hoặc đổi bộ lọc liên tục
    Bloomie.fetchJson = async (url, { method = 'GET', data = null, params = null, signal = undefined } = {}) => {
        const target = new URL(url, window.location.origin);

        if (params) {
            Object.entries(params).forEach(([key, value]) => {
                if (value !== null && value !== undefined && value !== '') {
                    target.searchParams.append(key, value);
                }
            });
        }

        const response = await fetch(target, {
            method,
            signal,
            credentials: 'same-origin',
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                // Laravel kiểm tra token này ở mọi request POST, PUT, PATCH, DELETE (chống tấn công CSRF)
                'X-CSRF-TOKEN': csrfToken,
                ...(data !== null ? { 'Content-Type': 'application/json' } : {}),
            },
            body: data !== null ? JSON.stringify(data) : undefined,
        });

        const payload = await response.json().catch(() => ({}));

        if (!response.ok) {
            const error = new Error(Bloomie.errorMessage(response.status, payload));
            error.status = response.status;
            error.payload = payload;
            throw error;
        }

        return payload;
    };

    /* ---------------------------------------------------------------- Nút đang xử lý */
    Bloomie.setLoading = (button, isLoading = true) => {
        if (!button) {
            return;
        }

        button.classList.toggle('is-loading', isLoading);
        button.setAttribute('aria-busy', String(isLoading));

        // Khóa nút ở vòng lặp sự kiện kế tiếp: nếu khóa ngay trong sự kiện submit, trình duyệt sẽ
        // bỏ tên/giá trị của nút ra khỏi dữ liệu form gửi đi
        setTimeout(() => {
            button.disabled = isLoading;
        }, 0);
    };

    /* ---------------------------------------------------------------- Số trên biểu tượng giỏ hàng */
    Bloomie.setCartCount = (count) => {
        document.querySelectorAll('[data-cart-count]').forEach((badge) => {
            badge.textContent = count;
            badge.dataset.cartCount = String(count);
            badge.classList.remove('is-bumping');
            void badge.offsetWidth; // ép trình duyệt tính lại để animation chạy lại từ đầu
            badge.classList.add('is-bumping');
        });
    };

    /* ---------------------------------------------------------------- Hộp xác nhận */
    let confirmElement = null;

    const buildConfirmModal = () => {
        confirmElement = document.createElement('div');
        confirmElement.className = 'modal fade bloom-modal';
        confirmElement.tabIndex = -1;
        confirmElement.setAttribute('aria-hidden', 'true');
        confirmElement.setAttribute('aria-labelledby', 'bloomConfirmTitle');
        confirmElement.innerHTML = `
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-body">
                        <span class="bloom-modal__icon" aria-hidden="true"><i class="bi bi-exclamation-lg"></i></span>
                        <h2 class="bloom-modal__title" id="bloomConfirmTitle"></h2>
                        <p class="bloom-modal__message"></p>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn-bloom btn-bloom--outline" data-bs-dismiss="modal" data-confirm-cancel></button>
                        <button type="button" class="btn-bloom" data-confirm-ok></button>
                    </div>
                </div>
            </div>`;
        document.body.append(confirmElement);
    };

    Bloomie.confirm = ({
        title = 'Bạn chắc chắn chứ?',
        message = '',
        confirmText = 'Đồng ý',
        cancelText = 'Hủy',
    } = {}) => {
        // Chưa tải được Bootstrap thì dùng hộp confirm mặc định của trình duyệt
        if (!window.bootstrap?.Modal) {
            return Promise.resolve(window.confirm(`${title}\n${message}`));
        }

        if (!confirmElement) {
            buildConfirmModal();
        }

        confirmElement.querySelector('.bloom-modal__title').textContent = title;
        confirmElement.querySelector('.bloom-modal__message').textContent = message;
        confirmElement.querySelector('[data-confirm-ok]').textContent = confirmText;
        confirmElement.querySelector('[data-confirm-cancel]').textContent = cancelText;

        const modal = window.bootstrap.Modal.getOrCreateInstance(confirmElement);

        return new Promise((resolve) => {
            let confirmed = false;

            confirmElement.querySelector('[data-confirm-ok]').onclick = () => {
                confirmed = true;
                modal.hide();
            };
            confirmElement.addEventListener('hidden.bs.modal', () => resolve(confirmed), { once: true });
            modal.show();
        });
    };

    /* ---------------------------------------------------------------- Form: xác nhận + chặn gửi 2 lần */
    document.addEventListener('submit', async (event) => {
        const form = event.target;

        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
            return;
        }

        // <form data-confirm="Nội dung câu hỏi"> dùng cho nút xóa, hủy đơn...: hỏi lại trước khi gửi
        if (form.dataset.confirm && form.dataset.confirmed !== 'true') {
            event.preventDefault();

            const isConfirmed = await Bloomie.confirm({
                title: form.dataset.confirmTitle || 'Bạn chắc chắn chứ?',
                message: form.dataset.confirm,
                confirmText: form.dataset.confirmButton || 'Đồng ý',
            });

            if (isConfirmed) {
                form.dataset.confirmed = 'true';
                form.requestSubmit(event.submitter ?? undefined);
            }

            return;
        }

        // Form POST (gồm cả @method PUT/DELETE): bấm lần 2 khi đang gửi sẽ bị bỏ qua, tránh tạo 2 đơn hàng
        if (form.method.toLowerCase() === 'post' && !form.hasAttribute('data-no-loading')) {
            if (form.dataset.submitting === 'true') {
                event.preventDefault();
                return;
            }

            form.dataset.submitting = 'true';
            Bloomie.setLoading(event.submitter ?? form.querySelector('[type="submit"]'), true);
        }
    });

    // Bấm "Quay lại" trên trình duyệt có thể khôi phục trang cũ từ bộ nhớ đệm, kèm nút đang loading: mở khóa lại
    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) {
            return;
        }

        document.querySelectorAll('form[data-submitting]').forEach((form) => delete form.dataset.submitting);
        document.querySelectorAll('.is-loading').forEach((button) => Bloomie.setLoading(button, false));
    });

    /* ---------------------------------------------------------------- Click: ẩn/hiện mật khẩu, đóng x-alert */
    document.addEventListener('click', (event) => {
        const passwordToggle = event.target.closest('[data-toggle-password]');

        if (passwordToggle) {
            const input = document.getElementById(passwordToggle.dataset.togglePassword);
            const willShow = input?.type === 'password';

            if (input) {
                input.type = willShow ? 'text' : 'password';
                passwordToggle.setAttribute('aria-pressed', String(willShow));
                passwordToggle.setAttribute('aria-label', willShow ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
                passwordToggle.querySelector('i').className = `bi ${willShow ? 'bi-eye-slash' : 'bi-eye'}`;
            }
        }

        const alertClose = event.target.closest('[data-dismiss-alert]');

        if (alertClose) {
            alertClose.closest('.bloom-alert')?.remove();
        }
    });

    /* ---------------------------------------------------------------- Form bản tin ở footer */
    // CSDL chưa có bảng lưu email bản tin nên chỉ kiểm tra định dạng và cảm ơn, không gửi lên server
    document.querySelectorAll('[data-newsletter-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            const emailInput = form.querySelector('input[type="email"]');

            if (!emailInput.value.trim() || !emailInput.checkValidity()) {
                Bloomie.toast('Email chưa đúng định dạng, bạn kiểm tra lại giúp Bloomie nhé.', 'error');
                emailInput.focus();
                return;
            }

            form.reset();
            Bloomie.toast('Cảm ơn bạn đã đăng ký nhận tin từ Bloomie!', 'success');
        });
    });

    /* ---------------------------------------------------------------- Flash message từ session */
    const flashData = document.getElementById('flash-messages');

    if (flashData) {
        try {
            JSON.parse(flashData.textContent).forEach(({ type, message }) => Bloomie.toast(message, type));
        } catch (error) {
            console.error('Không đọc được flash message', error);
        }
    }
})();
