/**
 * BLOOMIE · home.js · Hiệu ứng riêng của trang chủ · [TV2]
 * 1. Hero: 3 ảnh chuyển mờ (Swiper fade), thanh tiến trình chạy theo thời gian tự chuyển ảnh
 * 2. "Hàng mới về": carousel kéo ngang, thanh tiến trình thay cho chấm tròn
 * 3. "Shop the look": ghim section, cuộn dọc làm các bộ phối đồ chạy ngang (ScrollTrigger pin, chỉ desktop)
 * 4. Chấm hotspot trên ảnh lookbook: bấm để mở thẻ sản phẩm
 * 5. Flash sale: đồng hồ đếm ngược, mỗi chữ số "lật" khi đổi
 * Chỉ nạp ở trang chủ, sau Swiper (thứ tự defer trong home.blade.php).
 */
(() => {
    'use strict';

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const hasSwiper = typeof window.Swiper !== 'undefined';

    initHero();
    initProductCarousels();
    initLookbook();
    initHotspots();
    initCountdowns();

    /* ================================================================ 1. Hero */
    function initHero() {
        const container = document.querySelector('[data-hero-swiper]');

        if (!container || !hasSwiper) {
            return;
        }

        const bars = [...document.querySelectorAll('[data-hero-bar]')];
        const caption = document.querySelector('[data-hero-caption]');
        const counter = document.querySelector('[data-hero-index]');
        const captions = JSON.parse(container.dataset.captions || '[]');

        new Swiper(container, {
            effect: 'fade',
            fadeEffect: { crossFade: true },
            speed: prefersReducedMotion ? 0 : 1400,
            loop: true,
            autoplay: prefersReducedMotion ? false : { delay: 6000, disableOnInteraction: false },
            on: {
                slideChange(swiper) {
                    const index = swiper.realIndex;

                    // Thanh của ảnh đã xem tô đầy, các thanh sau để trống
                    bars.forEach((bar, barIndex) => bar.style.setProperty('--progress', barIndex < index ? '1' : '0'));

                    if (caption) {
                        caption.textContent = captions[index] ?? '';
                    }

                    if (counter) {
                        counter.textContent = String(index + 1).padStart(2, '0');
                    }
                },
                // Swiper báo tiến độ chờ (progress từ 1 về 0): tô dần thanh của ảnh hiện tại
                autoplayTimeLeft(swiper, timeLeft, progress) {
                    bars[swiper.realIndex]?.style.setProperty('--progress', String(1 - progress));
                },
            },
        });
    }

    /* ================================================================ 2. Carousel sản phẩm */
    function initProductCarousels() {
        if (!hasSwiper) {
            return;
        }

        document.querySelectorAll('[data-product-carousel]').forEach((element) => {
            const section = element.closest('section');

            new Swiper(element, {
                slidesPerView: 1.3,
                spaceBetween: 16,
                grabCursor: true,
                speed: 700,
                breakpoints: {
                    576: { slidesPerView: 2.2 },
                    992: { slidesPerView: 3.2, spaceBetween: 24 },
                    1200: { slidesPerView: 4, spaceBetween: 24 },
                },
                pagination: { el: section.querySelector('[data-carousel-progress]'), type: 'progressbar' },
                navigation: {
                    prevEl: section.querySelector('[data-carousel-prev]'),
                    nextEl: section.querySelector('[data-carousel-next]'),
                },
                a11y: { prevSlideMessage: 'Sản phẩm trước', nextSlideMessage: 'Sản phẩm tiếp theo' },
            });
        });
    }

    /* ================================================================ 3. Lookbook ghim + chạy ngang */
    function initLookbook() {
        const section = document.querySelector('[data-lookbook]');

        if (!section || typeof window.gsap === 'undefined' || typeof window.ScrollTrigger === 'undefined') {
            return;
        }

        const track = section.querySelector('[data-lookbook-track]');

        // matchMedia của GSAP: chỉ ghim trên màn hình lớn và khi người dùng không tắt chuyển động.
        // Điện thoại và chế độ giảm chuyển động dùng thanh cuộn ngang thông thường (CSS scroll-snap).
        gsap.matchMedia().add('(min-width: 992px) and (prefers-reduced-motion: no-preference)', () => {
            // Quãng chạy ngang = phần dải ảnh còn khuất bên phải vùng nhìn thấy (section cắt phần thừa)
            const distance = () => Math.max(0, track.scrollWidth - section.clientWidth);

            section.classList.add('is-pinned');

            gsap.to(track, {
                x: () => -distance(),
                ease: 'none',
                scrollTrigger: {
                    trigger: section,
                    start: 'top top',
                    end: () => `+=${distance()}`,
                    pin: true,
                    scrub: 1,
                    invalidateOnRefresh: true,
                    anticipatePin: 1,
                },
            });

            return () => section.classList.remove('is-pinned');
        });

        // Các hiệu ứng "hiện khi cuộn" phía dưới được tạo trước khi có đoạn ghim này:
        // sắp xếp lại theo vị trí và tính lại để chúng cộng thêm quãng cuộn của lookbook
        ScrollTrigger.sort?.();
        ScrollTrigger.refresh();
    }

    /* ================================================================ 4. Hotspot */
    function initHotspots() {
        const spots = document.querySelectorAll('[data-hotspot]');

        if (!spots.length) {
            return;
        }

        const closeAll = () => {
            spots.forEach((spot) => {
                spot.setAttribute('aria-expanded', 'false');
                spot.classList.remove('is-active');
                const card = document.getElementById(spot.getAttribute('aria-controls'));
                card?.classList.remove('is-open');

                if (card) {
                    card.hidden = true;
                }
            });
        };

        spots.forEach((spot) => {
            const card = document.getElementById(spot.getAttribute('aria-controls'));

            spot.addEventListener('click', (event) => {
                event.stopPropagation();
                const willOpen = card.hidden;
                closeAll();

                if (!willOpen) {
                    return;
                }

                card.hidden = false;
                spot.setAttribute('aria-expanded', 'true');
                spot.classList.add('is-active');
                requestAnimationFrame(() => card.classList.add('is-open'));
            });
        });

        document.querySelectorAll('[data-hotspot-close]').forEach((button) => button.addEventListener('click', closeAll));

        // Bấm ra ngoài thẻ hoặc nhấn Esc thì đóng
        document.addEventListener('click', (event) => {
            if (!event.target.closest('.hotspot-card, [data-hotspot]')) {
                closeAll();
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeAll();
            }
        });
    }

    /* ================================================================ 5. Đồng hồ flash sale */
    function initCountdowns() {
        document.querySelectorAll('[data-countdown]').forEach((countdown) => {
            // Server gửi số giây còn lại (không gửi giờ kết thúc) để không phụ thuộc đồng hồ máy khách bị lệch
            const endsAt = Date.now() + Number(countdown.dataset.countdown) * 1000;
            const units = {
                hours: countdown.querySelector('[data-unit="hours"]'),
                minutes: countdown.querySelector('[data-unit="minutes"]'),
                seconds: countdown.querySelector('[data-unit="seconds"]'),
            };

            const flipTo = (slot, digit) => {
                if (slot.dataset.value === digit) {
                    return;
                }

                slot.dataset.value = digit;

                if (prefersReducedMotion) {
                    slot.querySelector('.flip-digit__value').textContent = digit;
                    return;
                }

                // Tab chạy nền thì trình duyệt tạm dừng animation nên chữ số cũ chưa kịp bị xóa: dọn trước khi lật tiếp
                slot.querySelectorAll('.flip-digit__value.is-out').forEach((old) => old.remove());

                // Chữ số cũ lật lên rồi biến mất, chữ số mới lật xuống từ trên (chỉ dùng transform + opacity)
                const current = slot.querySelector('.flip-digit__value:not(.is-out)');
                const next = document.createElement('span');
                next.className = 'flip-digit__value is-in';
                next.textContent = digit;

                if (current) {
                    current.classList.add('is-out');
                    // Trình đọc màn hình chỉ đọc chữ số mới, không đọc lẫn chữ số đang lật đi
                    current.setAttribute('aria-hidden', 'true');
                    current.addEventListener('animationend', () => current.remove(), { once: true });
                }

                slot.append(next);
            };

            const render = () => {
                const secondsLeft = Math.max(0, Math.round((endsAt - Date.now()) / 1000));
                const values = {
                    hours: Math.floor(secondsLeft / 3600),
                    minutes: Math.floor((secondsLeft % 3600) / 60),
                    seconds: secondsLeft % 60,
                };

                Object.entries(values).forEach(([unit, value]) => {
                    const digits = String(value).padStart(2, '0').split('');
                    units[unit]?.querySelectorAll('.flip-digit').forEach((slot, index) => flipTo(slot, digits[index]));
                });

                if (secondsLeft === 0) {
                    clearInterval(timer);
                    countdown.classList.add('is-ended');
                }
            };

            const timer = setInterval(render, 1000);
            render();
        });
    }
})();
