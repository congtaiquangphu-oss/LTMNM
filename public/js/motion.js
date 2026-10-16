/**
 * BLOOMIE · motion.js · Chuyển động toàn trang (trang khách) · [TV2]
 *
 * 1. Header: đổi nền khi cuộn, cuộn xuống ẩn, cuộn lên hiện              (không cần GSAP)
 * 2. Mega menu: mở bằng rê chuột hoặc phím Tab, ảnh minh họa đổi theo cột  (không cần GSAP)
 * 3. Cuộn mượt Lenis, đồng bộ với ScrollTrigger
 * 4. Hiện dần khi cuộn tới:
 *      [data-reveal]          trượt lên + hiện dần     [data-reveal="fade"]   chỉ hiện dần
 *      [data-reveal="image"]  ảnh mở như màn kéo lên    [data-reveal-stagger]  các con hiện lần lượt (0,08s)
 *      [data-split]           chữ hiện từng dòng qua khung che (SplitText); data-split="load" chạy ngay khi vào trang
 *      [data-parallax="10"]   ảnh trôi chậm hơn trang (10 = biên độ % chiều cao)
 *
 * Quy tắc an toàn: mỗi phần tự kiểm tra phần tử có tồn tại không nên trang nào thiếu phần tử cũng không lỗi;
 * không tải được GSAP thì gỡ class js-motion để mọi nội dung hiện đầy đủ;
 * người dùng bật "giảm chuyển động" thì tắt Lenis, parallax, chữ trượt, chỉ giữ mờ dần nhẹ.
 */
(() => {
    'use strict';

    const root = document.documentElement;
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const hasGsap = typeof window.gsap !== 'undefined' && typeof window.ScrollTrigger !== 'undefined';
    const Bloomie = (window.Bloomie = window.Bloomie || {});

    initHeader();
    initMegaMenu();

    if (!hasGsap) {
        root.classList.remove('js-motion');
        return;
    }

    window.bloomieMotionReady = true;
    gsap.registerPlugin(ScrollTrigger);

    if (typeof window.SplitText !== 'undefined') {
        gsap.registerPlugin(SplitText);
    }

    initLenis();

    // Hiệu ứng nội dung chạy sau preloader (lần đầu vào trang) để người xem không bỏ lỡ
    afterPreloader(() => {
        // Đoạn khởi động trong <head> đã gỡ js-motion (JS tải quá chậm): nội dung đang hiện sẵn, không ẩn lại
        if (!root.classList.contains('js-motion')) {
            return;
        }

        initSplitText();
        initReveal();
        initStagger(document);
        initParallax();
        ScrollTrigger.refresh();
    });

    // Web font tải xong làm chữ đổi kích thước: tính lại vị trí các mốc cuộn
    document.fonts?.ready.then(() => ScrollTrigger.refresh());

    // Cho file JS khác dùng lại, VD filters.js gọi sau khi chèn lưới sản phẩm mới bằng AJAX
    Bloomie.motion = {
        refresh: () => ScrollTrigger.refresh(),
        revealStagger: (container) => {
            initStagger(container);
            // Nội dung mới làm trang dài/ngắn đi: tính lại vị trí mọi mốc cuộn bên dưới
            ScrollTrigger.refresh();
        },
    };

    /* ================================================================ 1. Header */
    function initHeader() {
        const header = document.querySelector('[data-site-header]');

        if (!header) {
            return;
        }

        let lastScrollY = window.scrollY;
        let isTicking = false;

        const update = () => {
            const scrollY = window.scrollY;
            const delta = scrollY - lastScrollY;

            header.classList.toggle('is-scrolled', scrollY > 8);

            // Bỏ qua dịch chuyển rất nhỏ để header không chớp khi cuộn chậm hoặc dùng touchpad
            if (Math.abs(delta) > 6) {
                const shouldHide = delta > 0
                    && scrollY > header.offsetHeight * 2
                    && !header.classList.contains('is-menu-open');

                header.classList.toggle('is-hidden', shouldHide);
                lastScrollY = scrollY;
            }

            isTicking = false;
        };

        // requestAnimationFrame: gom nhiều sự kiện cuộn thành tối đa 1 lần cập nhật mỗi khung hình
        window.addEventListener('scroll', () => {
            if (!isTicking) {
                isTicking = true;
                requestAnimationFrame(update);
            }
        }, { passive: true });

        // Dùng phím Tab đi vào header đang ẩn thì hiện lại
        header.addEventListener('focusin', () => header.classList.remove('is-hidden'));

        update();
    }

    /* ================================================================ 2. Mega menu */
    function initMegaMenu() {
        const header = document.querySelector('[data-site-header]');

        document.querySelectorAll('[data-mega]').forEach((item) => {
            const trigger = item.querySelector('[data-mega-trigger]');
            const panel = item.querySelector('[data-mega-panel]');

            if (!trigger || !panel) {
                return;
            }

            let closeTimer = null;

            const setOpen = (isOpen) => {
                clearTimeout(closeTimer);
                item.classList.toggle('is-open', isOpen);
                header?.classList.toggle('is-menu-open', isOpen);
                trigger.setAttribute('aria-expanded', String(isOpen));
            };

            item.addEventListener('mouseenter', () => setOpen(true));
            // Trễ một chút khi rời chuột để di chuột chéo xuống menu không bị đóng giữa chừng
            item.addEventListener('mouseleave', () => {
                closeTimer = setTimeout(() => setOpen(false), 150);
            });
            item.addEventListener('focusin', () => setOpen(true));
            item.addEventListener('focusout', (event) => {
                if (!item.contains(event.relatedTarget)) {
                    setOpen(false);
                }
            });
            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && item.classList.contains('is-open')) {
                    setOpen(false);
                    trigger.focus();
                }
            });

            // Ảnh minh họa đổi theo cột danh mục đang rê chuột
            const preview = panel.querySelector('[data-mega-preview]');
            const caption = panel.querySelector('[data-mega-preview-caption]');
            const feature = panel.querySelector('[data-mega-feature]');

            if (!preview) {
                return;
            }

            panel.querySelectorAll('[data-mega-image]').forEach((column) => {
                column.addEventListener('mouseenter', () => {
                    const imageUrl = column.dataset.megaImage;

                    if (preview.dataset.current === imageUrl) {
                        return;
                    }

                    preview.dataset.current = imageUrl;
                    preview.classList.add('is-swapping');

                    setTimeout(() => {
                        preview.onload = () => preview.classList.remove('is-swapping');
                        preview.src = imageUrl;

                        if (caption) {
                            caption.textContent = column.dataset.megaCaption;
                        }

                        if (feature) {
                            feature.href = column.querySelector('a')?.href ?? feature.href;
                        }
                    }, 180);
                });
            });
        });
    }

    /* ================================================================ 3. Cuộn mượt Lenis */
    function initLenis() {
        if (prefersReducedMotion || typeof window.Lenis === 'undefined') {
            return;
        }

        const lenis = new Lenis({ duration: 1.1, smoothWheel: true });

        // Dùng chung "đồng hồ" của GSAP để Lenis và ScrollTrigger cập nhật cùng một nhịp, không lệch nhau
        lenis.on('scroll', ScrollTrigger.update);
        gsap.ticker.add((time) => lenis.raf(time * 1000));
        gsap.ticker.lagSmoothing(0);

        // Mở menu mobile, giỏ hàng, modal: tạm dừng cuộn mượt để không cuộn lẫn trang phía sau
        ['show.bs.offcanvas', 'show.bs.modal'].forEach((name) => document.addEventListener(name, () => lenis.stop()));
        ['hidden.bs.offcanvas', 'hidden.bs.modal'].forEach((name) => document.addEventListener(name, () => lenis.start()));

        Bloomie.lenis = lenis;
    }

    /* ================================================================ 4. Hiện dần khi cuộn */
    function scrollTriggerFor(element) {
        return { trigger: element, start: 'top 88%', once: true };
    }

    function initReveal() {
        gsap.utils.toArray('[data-reveal]').forEach((element) => {
            const type = element.dataset.reveal;

            if (prefersReducedMotion) {
                gsap.fromTo(element, { autoAlpha: 0 }, { autoAlpha: 1, duration: .6, scrollTrigger: scrollTriggerFor(element) });
                return;
            }

            if (type === 'image') {
                // Màn kéo lên: phần bị cắt phía trên giảm từ 100% về 0%; ảnh bên trong thu nhẹ từ 1.15 về 1
                gsap.fromTo(element, { clipPath: 'inset(100% 0% 0% 0%)' }, {
                    clipPath: 'inset(0% 0% 0% 0%)',
                    duration: 1.3,
                    ease: 'power4.inOut',
                    scrollTrigger: scrollTriggerFor(element),
                });

                const image = element.querySelector('img:not([data-parallax])');

                if (image) {
                    gsap.fromTo(image, { scale: 1.15 }, { scale: 1, duration: 1.6, ease: 'power3.out', scrollTrigger: scrollTriggerFor(element) });
                }

                return;
            }

            gsap.fromTo(element, { autoAlpha: 0, y: type === 'fade' ? 0 : 32 }, {
                autoAlpha: 1,
                y: 0,
                duration: 1,
                ease: 'power3.out',
                scrollTrigger: scrollTriggerFor(element),
            });
        });
    }

    function initStagger(scope) {
        scope.querySelectorAll('[data-reveal-stagger]').forEach((group) => {
            gsap.fromTo(Array.from(group.children), { autoAlpha: 0, y: prefersReducedMotion ? 0 : 24 }, {
                autoAlpha: 1,
                y: 0,
                duration: .8,
                ease: 'power3.out',
                stagger: .08,
                scrollTrigger: scrollTriggerFor(group),
            });
        });
    }

    function initSplitText() {
        document.querySelectorAll('[data-split]').forEach((element) => {
            const playOnLoad = element.dataset.split === 'load';
            const scrollTrigger = playOnLoad ? undefined : scrollTriggerFor(element);

            if (prefersReducedMotion || typeof window.SplitText === 'undefined') {
                gsap.set(element, { visibility: 'visible' });
                gsap.fromTo(element, { autoAlpha: 0 }, { autoAlpha: 1, duration: .8, scrollTrigger });
                return;
            }

            SplitText.create(element, {
                type: 'lines',
                mask: 'lines',           // mỗi dòng nằm trong 1 khung che: chữ trượt lên "chui ra" từ dưới
                linesClass: 'split-line',
                autoSplit: true,         // tự tách lại khi đổi kích thước màn hình hoặc web font tải xong
                onSplit(self) {
                    gsap.set(element, { visibility: 'visible' });

                    return gsap.from(self.lines, {
                        yPercent: 110,
                        duration: 1.1,
                        ease: 'power4.out',
                        stagger: .12,
                        scrollTrigger,
                    });
                },
            });
        });
    }

    function initParallax() {
        if (prefersReducedMotion) {
            return;
        }

        gsap.utils.toArray('[data-parallax]').forEach((element) => {
            const distance = parseFloat(element.dataset.parallax) || 10;

            // Phóng ảnh lớn hơn khung một chút để khi trôi lên xuống không lộ khoảng trống
            gsap.set(element, { scale: 1 + distance / 100 });
            gsap.fromTo(element, { yPercent: -distance / 2 }, {
                yPercent: distance / 2,
                ease: 'none',
                scrollTrigger: {
                    trigger: element.parentElement,
                    start: 'top bottom',
                    end: 'bottom top',
                    scrub: true,
                },
            });
        });
    }

    function afterPreloader(callback) {
        if (window.bloomiePreloader) {
            document.addEventListener('bloomie:preloader-done', callback, { once: true });
            return;
        }

        callback();
    }
})();
