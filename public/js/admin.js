/**
 * BLOOMIE · admin.js · JavaScript của trang quản trị · [TV4]
 *
 * 1. Số liệu trang Tổng quan đếm tăng dần khi tải
 * 2. Biểu đồ Chart.js: đường doanh thu 6 tháng, tròn doanh thu theo danh mục
 * 3. Bộ lọc: đổi ô chọn là lọc ngay (data-auto-submit)
 * 4. Form sản phẩm: thêm/xóa dòng biến thể, sắp xếp ảnh, xem trước ảnh sắp tải lên
 * 5. Form danh mục: xem trước ảnh; form mã giảm giá: ẩn ô "giảm tối đa" khi chọn loại số tiền
 * Mỗi phần tự kiểm tra phần tử có trên trang không, nên nạp chung cho mọi trang quản trị vẫn không lỗi.
 */
(() => {
    'use strict';

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    // toLocaleString('vi-VN') nhóm hàng nghìn bằng dấu chấm: 1250000 thành "1.250.000"
    const formatNumber = (value) => Math.round(value).toLocaleString('vi-VN');
    const formatCurrency = (value) => `${formatNumber(value)}₫`;
    const formatShortCurrency = (value) => {
        if (value >= 1e6) {
            return `${(value / 1e6).toLocaleString('vi-VN', { maximumFractionDigits: 1 })}tr`;
        }

        return value >= 1e3 ? `${Math.round(value / 1e3)}k` : String(value);
    };

    /* ================================================================ 1. Số đếm tăng dần */
    document.querySelectorAll('[data-count-up]').forEach((element) => {
        const target = Number(element.dataset.countUp);
        const format = element.dataset.format === 'currency' ? formatCurrency : formatNumber;

        // Người dùng tắt chuyển động: giữ nguyên số server đã in sẵn
        if (!Number.isFinite(target) || target <= 0 || prefersReducedMotion) {
            return;
        }

        const duration = 1200;
        const startedAt = performance.now();

        const tick = (now) => {
            const progress = Math.min(1, (now - startedAt) / duration);
            // Chậm dần về cuối (ease-out bậc 3): số chạy nhanh lúc đầu, "đậu" nhẹ nhàng vào giá trị thật
            const eased = 1 - (1 - progress) ** 3;
            element.textContent = format(target * eased);

            if (progress < 1) {
                requestAnimationFrame(tick);
            }
        };

        element.textContent = format(0);
        requestAnimationFrame(tick);
    });

    /* ================================================================ 2. Biểu đồ */
    const chartDataElement = document.getElementById('dashboardCharts');

    if (chartDataElement && window.Chart) {
        const data = JSON.parse(chartDataElement.textContent);
        const styles = getComputedStyle(document.documentElement);
        const token = (name) => styles.getPropertyValue(name).trim();
        // Bảng màu thương hiệu: hồng đậm, ca cao, sage, hồng nhạt...
        const palette = [token('--rose-deep'), token('--ink'), token('--sage'), token('--blush-400'), token('--rose-ink'), token('--muted-strong'), token('--blush-200'), token('--sage-ink')];

        window.Chart.defaults.font.family = token('--font-body');
        window.Chart.defaults.color = token('--muted-strong');
        window.Chart.defaults.animation = prefersReducedMotion ? false : { duration: 900 };

        const revenueCanvas = document.getElementById('revenueChart');

        if (revenueCanvas) {
            new window.Chart(revenueCanvas, {
                type: 'line',
                data: {
                    labels: data.revenueByMonth.labels,
                    datasets: [{
                        label: 'Doanh thu',
                        data: data.revenueByMonth.values,
                        borderColor: token('--rose-deep'),
                        backgroundColor: 'rgba(184, 92, 128, .12)',
                        fill: true,
                        tension: 0.35,
                        pointRadius: 4,
                        pointBackgroundColor: token('--white'),
                        pointBorderWidth: 2,
                    }],
                },
                options: {
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: { callbacks: { label: (context) => ` ${formatCurrency(context.parsed.y)}` } },
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { callback: (value) => formatShortCurrency(value) } },
                        x: { grid: { display: false } },
                    },
                },
            });
        }

        const categoryCanvas = document.getElementById('categoryChart');

        if (categoryCanvas) {
            new window.Chart(categoryCanvas, {
                type: 'doughnut',
                data: {
                    labels: data.revenueByCategory.labels,
                    datasets: [{
                        data: data.revenueByCategory.values,
                        backgroundColor: data.revenueByCategory.values.map((_, index) => palette[index % palette.length]),
                        borderColor: token('--white'),
                        borderWidth: 2,
                    }],
                },
                options: {
                    maintainAspectRatio: false,
                    cutout: '62%',
                    plugins: {
                        legend: { position: 'bottom', labels: { boxWidth: 12, padding: 14 } },
                        tooltip: { callbacks: { label: (context) => ` ${context.label}: ${formatCurrency(context.parsed)}` } },
                    },
                },
            });
        }
    }

    /* ================================================================ 3. Lọc tự gửi */
    document.addEventListener('change', (event) => {
        const control = event.target.closest('[data-auto-submit]');

        if (control?.form) {
            control.form.requestSubmit();
        }
    });

    /* ================================================================ 4. Form sản phẩm */
    const variantList = document.querySelector('[data-variant-list]');
    const variantTemplate = document.querySelector('[data-variant-template]');

    if (variantList && variantTemplate) {
        // Chỉ số của dòng mới chỉ cần KHÔNG TRÙNG dòng đang có; server đánh lại 0, 1, 2 khi nhận
        let nextIndex = variantList.querySelectorAll('[data-variant-row]').length;

        document.querySelector('[data-variant-add]')?.addEventListener('click', () => {
            variantList.insertAdjacentHTML('beforeend', variantTemplate.innerHTML.replaceAll('__INDEX__', String(nextIndex)));
            nextIndex++;
            variantList.lastElementChild?.querySelector('input[type="text"]')?.focus();
        });

        variantList.addEventListener('click', (event) => {
            const removeButton = event.target.closest('[data-variant-remove]');

            if (!removeButton) {
                return;
            }

            if (variantList.querySelectorAll('[data-variant-row]').length === 1) {
                window.Bloomie?.toast('Sản phẩm cần ít nhất 1 biến thể.', 'warning');
                return;
            }

            removeButton.closest('[data-variant-row]').remove();
        });
    }

    // Đổi thứ tự ảnh: di chuyển cả khối ảnh trong DOM, các ô ẩn image_order[] đi theo nên thứ tự gửi lên đúng thứ tự mới
    document.querySelector('[data-image-manager]')?.addEventListener('click', (event) => {
        const moveButton = event.target.closest('[data-image-move]');

        if (!moveButton) {
            return;
        }

        const item = moveButton.closest('[data-image-item]');
        const isMovingBack = Number(moveButton.dataset.imageMove) < 0;
        const sibling = isMovingBack ? item.previousElementSibling : item.nextElementSibling;

        if (!sibling) {
            return;
        }

        if (isMovingBack) {
            sibling.before(item);
        } else {
            sibling.after(item);
        }

        moveButton.focus();
    });

    // Xem trước ảnh sắp tải lên: tạo URL tạm từ file trên máy, chưa gửi gì lên server
    const uploadInput = document.querySelector('[data-upload-input]');
    const uploadPreview = document.querySelector('[data-upload-preview]');

    if (uploadInput && uploadPreview) {
        uploadInput.addEventListener('change', () => {
            uploadPreview.replaceChildren();

            [...uploadInput.files].forEach((file) => {
                const item = document.createElement('li');
                const image = document.createElement('img');
                const caption = document.createElement('span');

                image.src = URL.createObjectURL(file);
                image.alt = '';
                image.width = 96;
                image.height = 128;
                image.addEventListener('load', () => URL.revokeObjectURL(image.src), { once: true });
                // Tên file do người dùng đặt: gán bằng textContent, không ghép vào HTML
                caption.textContent = `${file.name} · ${(file.size / 1024 / 1024).toFixed(1)}MB`;
                item.classList.toggle('is-too-big', file.size > 2 * 1024 * 1024);
                item.append(image, caption);
                uploadPreview.append(item);
            });
        });
    }

    /* ================================================================ 5. Form danh mục, mã giảm giá */
    const singleImageInput = document.querySelector('[data-image-input]');
    const singleImagePreview = document.querySelector('[data-image-preview]');

    if (singleImageInput && singleImagePreview) {
        singleImageInput.addEventListener('change', () => {
            const [file] = singleImageInput.files;

            if (file) {
                singleImagePreview.src = URL.createObjectURL(file);
            }
        });
    }

    const couponType = document.querySelector('[data-coupon-type]');
    const percentOnlyFields = document.querySelectorAll('[data-percent-only]');

    couponType?.addEventListener('change', () => {
        percentOnlyFields.forEach((field) => {
            field.hidden = couponType.value !== 'percent';
        });
    });
})();
