/**
 * BLOOMIE · filters.js · Lọc sản phẩm bằng AJAX ở trang danh sách · [TV2]
 *
 * - Đổi giá, size, màu, giảm giá, sắp xếp, chuyển trang: gọi API lấy HTML lưới mới, KHÔNG tải lại trang.
 * - history.pushState cập nhật URL, nên copy link hay F5 vẫn giữ nguyên bộ lọc; nút Back/Forward hoạt động.
 * - Đổi danh mục: chuyển hẳn sang trang danh mục đó (tiêu đề, breadcrumb, SEO đều khác).
 * - Trong lúc chờ: khung xương (skeleton) tông hồng, không dùng spinner.
 * - Nút đổi lưới 2/3/4 cột, lựa chọn được nhớ trong localStorage của trình duyệt.
 */
(() => {
    'use strict';

    const form = document.querySelector('[data-filter-form]');
    const results = document.querySelector('[data-product-results]');

    if (!form || !results) {
        return;
    }

    const Bloomie = window.Bloomie;
    const apiUrl = form.dataset.apiUrl;
    const pageUrl = form.dataset.pageUrl;
    const pagePath = new URL(pageUrl, window.location.origin).pathname;
    const totalElement = document.querySelector('[data-listing-total]');
    const GRID_STORAGE_KEY = 'bloomie:grid-cols';
    const SKELETON_COUNT = 8;
    let controller = null;
    let debounceTimer = null;

    /* ---------------------------------------------------------------- Đọc / ghi bộ lọc */
    // Tham số hiển thị trên URL: bỏ ô trống, bỏ category (đã nằm trong đường dẫn /danh-muc/...), bỏ sort mặc định
    const paramsFromForm = () => {
        const params = new URLSearchParams();

        new FormData(form).forEach((value, key) => {
            if (key !== 'category' && value !== '') {
                params.append(key, value);
            }
        });

        if (params.get('sort') === 'newest') {
            params.delete('sort');
        }

        return params;
    };

    const syncFormFromParams = (params) => {
        form.querySelectorAll('[data-filter-control]').forEach((control) => {
            const name = control.name;

            if (control.type === 'checkbox' || control.type === 'radio') {
                const values = params.getAll(name);
                control.checked = control.type === 'radio' && control.value === '' ? values.length === 0 : values.includes(control.value);
            }
        });

        document.querySelectorAll('select[form="filterForm"]').forEach((select) => {
            select.value = params.get(select.name) || select.options[0].value;
        });
    };

    /* ---------------------------------------------------------------- Lưới 2/3/4 cột */
    const storedColumns = () => {
        try {
            return localStorage.getItem(GRID_STORAGE_KEY) || '';
        } catch {
            return '';
        }
    };

    const applyGridColumns = () => {
        const columns = storedColumns();

        results.querySelectorAll('[data-product-grid]').forEach((grid) => {
            if (columns) {
                grid.dataset.cols = columns;
            } else {
                delete grid.dataset.cols;
            }
        });

        document.querySelectorAll('[data-grid-cols]').forEach((button) => {
            button.setAttribute('aria-pressed', String(button.dataset.gridCols === (columns || '3')));
        });
    };

    document.querySelectorAll('[data-grid-cols]').forEach((button) => {
        button.addEventListener('click', () => {
            try {
                localStorage.setItem(GRID_STORAGE_KEY, button.dataset.gridCols);
            } catch {
                // Trình duyệt chặn localStorage (chế độ riêng tư): vẫn đổi được cho lần xem này
            }
            applyGridColumns();
            results.querySelectorAll('[data-product-grid]').forEach((grid) => {
                grid.dataset.cols = button.dataset.gridCols;
            });
        });
    });

    /* ---------------------------------------------------------------- Tải kết quả */
    const showSkeleton = () => {
        const card = `
            <div class="product-skeleton" aria-hidden="true">
                <div class="skeleton product-skeleton__image"></div>
                <div class="skeleton product-skeleton__line"></div>
                <div class="skeleton product-skeleton__line product-skeleton__line--short"></div>
            </div>`;

        results.setAttribute('aria-busy', 'true');
        results.innerHTML = `<div class="product-grid" data-product-grid>${card.repeat(SKELETON_COUNT)}</div>`;
        applyGridColumns();
    };

    const load = async (params, { push = true, scrollToResults = false } = {}) => {
        // Hủy request đang chờ: khách bấm liên tục thì chỉ kết quả của lần bấm cuối được hiện
        controller?.abort();
        controller = new AbortController();

        const apiParams = new URLSearchParams(params);
        const category = form.querySelector('[name="category"]:checked')?.value;

        if (category) {
            apiParams.set('category', category);
        }

        const previousHtml = results.innerHTML;
        const startedAt = performance.now();
        showSkeleton();

        try {
            const data = await Bloomie.fetchJson(`${apiUrl}?${apiParams}`, { signal: controller.signal });

            // Giữ khung xương tối thiểu 250ms để giao diện không "nháy" khi server trả quá nhanh
            await new Promise((resolve) => setTimeout(resolve, Math.max(0, 250 - (performance.now() - startedAt))));

            results.innerHTML = data.html;

            if (totalElement) {
                totalElement.textContent = data.total;
            }

            if (push) {
                const query = params.toString();
                history.pushState({ bloomieFilters: true }, '', query ? `${pagePath}?${query}` : pagePath);
            }

            applyGridColumns();
            Bloomie.motion?.revealStagger(results);

            if (scrollToResults) {
                const top = results.getBoundingClientRect().top + window.scrollY - 120;
                Bloomie.lenis ? Bloomie.lenis.scrollTo(top) : window.scrollTo({ top, behavior: 'smooth' });
            }
        } catch (error) {
            if (error.name === 'AbortError') {
                return;
            }

            results.innerHTML = previousHtml;
            Bloomie.toast(error.message || 'Không tải được sản phẩm, bạn thử lại nhé.', 'error');
        } finally {
            results.setAttribute('aria-busy', 'false');
        }
    };

    const reloadFromForm = () => {
        clearTimeout(debounceTimer);
        // Gom các thay đổi liên tiếp trong 200ms thành 1 lần gọi API (VD tick nhanh 3 size)
        debounceTimer = setTimeout(() => load(paramsFromForm()), 200);
    };

    /* ---------------------------------------------------------------- Sự kiện */
    form.addEventListener('change', (event) => {
        const control = event.target;

        if (control.name === 'category') {
            const params = paramsFromForm();
            window.location.assign(params.toString() ? `${control.dataset.url}?${params}` : control.dataset.url);
            return;
        }

        reloadFromForm();
    });

    // Ô sắp xếp nằm ngoài <form> (gắn bằng form="filterForm") nên sự kiện change không nổi lên form
    document.querySelectorAll('select[form="filterForm"]').forEach((select) => {
        select.addEventListener('change', reloadFromForm);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        load(paramsFromForm());
        window.bootstrap?.Offcanvas.getInstance(document.getElementById('filterPanel'))?.hide();
    });

    form.querySelector('[data-filter-reset]')?.addEventListener('click', (event) => {
        event.preventDefault();
        syncFormFromParams(new URLSearchParams());
        load(new URLSearchParams());
    });

    // Link phân trang, chip bỏ lọc, nút "Xóa bộ lọc" trong kết quả: tải bằng AJAX nếu cùng trang danh sách
    results.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');

        if (!link || !link.closest('[data-filter-pagination], .active-filters, .empty-state')) {
            return;
        }

        const url = new URL(link.href, window.location.origin);

        if (url.pathname !== pagePath) {
            return;
        }

        event.preventDefault();
        syncFormFromParams(url.searchParams);
        load(url.searchParams, { scrollToResults: link.closest('[data-filter-pagination]') !== null });
    });

    // Nút Back/Forward của trình duyệt: lấy bộ lọc từ URL rồi tải lại kết quả, không thêm lịch sử mới
    window.addEventListener('popstate', () => {
        const params = new URLSearchParams(window.location.search);
        syncFormFromParams(params);
        load(params, { push: false });
    });

    history.replaceState({ bloomieFilters: true }, '', window.location.href);
    applyGridColumns();
})();
