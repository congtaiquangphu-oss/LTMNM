/**
 * BLOOMIE · search.js · Ô tìm kiếm toàn màn hình với gợi ý sản phẩm · [TV2]
 *
 * - Mở bằng mọi phần tử [data-search-open] (kính lúp trên header), đóng bằng nút X hoặc phím Esc.
 * - Gợi ý sau khi khách NGỪNG gõ 300ms (debounce): gõ "đầm lụa" 7 phím chỉ tốn 1 request thay vì 7.
 * - Kết quả dựng bằng createElement + textContent (không ghép chuỗi HTML) để dữ liệu không thể chèn mã độc.
 */
(() => {
    'use strict';

    const overlay = document.querySelector('[data-search-overlay]');

    if (!overlay) {
        return;
    }

    const Bloomie = window.Bloomie;
    const input = overlay.querySelector('[data-search-input]');
    const resultsBox = overlay.querySelector('[data-search-results]');
    const popularBox = overlay.querySelector('[data-search-popular]');
    const suggestUrl = overlay.dataset.suggestUrl;
    const DEBOUNCE_MS = 300;
    let lastTrigger = null;
    let debounceTimer = null;
    let controller = null;

    /* ---------------------------------------------------------------- Mở / đóng */
    const open = (trigger) => {
        lastTrigger = trigger;
        overlay.hidden = false;
        // Đợi 1 khung hình để trình duyệt vẽ trạng thái ẩn trước, rồi mới thêm class để có hiệu ứng mờ dần
        requestAnimationFrame(() => overlay.classList.add('is-open'));
        document.documentElement.classList.add('is-search-open');
        Bloomie.lenis?.stop();
        setTimeout(() => input.focus(), 80);
    };

    const close = () => {
        overlay.classList.remove('is-open');
        document.documentElement.classList.remove('is-search-open');
        Bloomie.lenis?.start();
        setTimeout(() => {
            overlay.hidden = true;
        }, 350);
        lastTrigger?.focus();
    };

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-search-open]');

        if (trigger) {
            event.preventDefault();
            open(trigger);
            return;
        }

        if (event.target.closest('[data-search-close]')) {
            close();
        }
    });

    // Giữ phím Tab chạy vòng trong ô tìm kiếm (không lọt xuống trang phía sau)
    overlay.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            close();
            return;
        }

        if (event.key !== 'Tab') {
            return;
        }

        const focusable = [...overlay.querySelectorAll('a[href], button, input')].filter((element) => element.offsetParent !== null);
        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });

    /* ---------------------------------------------------------------- Gợi ý */
    const element = (tag, className, text) => {
        const node = document.createElement(tag);
        node.className = className;

        if (text !== undefined) {
            node.textContent = text;
        }

        return node;
    };

    const renderMessage = (text) => {
        resultsBox.replaceChildren(element('p', 'search-results__empty', text));
    };

    const renderSkeleton = () => {
        const list = element('ul', 'search-results');

        for (let index = 0; index < 3; index++) {
            const item = element('li', 'search-result search-result--skeleton');
            item.append(element('span', 'skeleton search-result__thumb'), element('span', 'skeleton product-skeleton__line'));
            list.append(item);
        }

        resultsBox.replaceChildren(list);
    };

    const renderResults = ({ items, total, all_url: allUrl }, keyword) => {
        if (!items.length) {
            renderMessage(`Không tìm thấy sản phẩm nào cho “${keyword}”. Bạn thử từ khóa khác nhé.`);
            return;
        }

        const list = element('ul', 'search-results');

        items.forEach((item) => {
            const listItem = document.createElement('li');
            const link = element('a', 'search-result');
            link.href = item.url;

            const image = element('img', 'search-result__thumb');
            image.src = item.image;
            image.alt = '';
            image.width = 60;
            image.height = 80;
            image.loading = 'lazy';

            const body = element('span', 'search-result__body');
            const price = element('span', 'search-result__price', item.price);

            if (item.original_price) {
                price.append(' ', element('del', 'search-result__original', item.original_price));
            }

            body.append(
                element('span', 'search-result__category', item.category),
                element('span', 'search-result__name', item.name),
                price,
            );
            link.append(image, body);
            listItem.append(link);
            list.append(listItem);
        });

        const allLink = element('a', 'link-underline search-results__all', `Xem tất cả ${total} kết quả`);
        allLink.href = allUrl;

        resultsBox.replaceChildren(list, allLink);
    };

    const search = async (keyword) => {
        controller?.abort();

        if (keyword.length < 2) {
            resultsBox.replaceChildren();
            popularBox.hidden = false;
            return;
        }

        popularBox.hidden = true;
        controller = new AbortController();
        resultsBox.setAttribute('aria-busy', 'true');
        renderSkeleton();

        try {
            const data = await Bloomie.fetchJson(suggestUrl, { params: { q: keyword }, signal: controller.signal });
            renderResults(data, keyword);
        } catch (error) {
            if (error.name !== 'AbortError') {
                renderMessage(error.message);
            }
        } finally {
            resultsBox.setAttribute('aria-busy', 'false');
        }
    };

    input.addEventListener('input', () => {
        clearTimeout(debounceTimer);
        const keyword = input.value.trim();
        debounceTimer = setTimeout(() => search(keyword), DEBOUNCE_MS);
    });
})();
