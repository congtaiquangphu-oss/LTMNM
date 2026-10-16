{{--
    TRANG MẪU GIAO DIỆN (design system) · chỉ có khi APP_ENV=local · [TV2]
    Gom mọi màu, chữ, nút, form, component, hiệu ứng ở một chỗ để cả nhóm làm giao diện đồng bộ
    và chụp ảnh cho chương "Thiết kế giao diện" trong báo cáo. Mở tại /design-system.
--}}
@extends('layouts.app')

@section('title', 'Design system')
@section('meta_description', 'Trang mẫu giao diện Soft Editorial của Bloomie.')

@php
    // [tên token, mã màu, công dụng, tỉ lệ tương phản khi làm màu chữ trên nền --blush-50]
    $swatches = [
        ['--ink', '#2B1E24', 'Tiêu đề, nút chính, footer', '15,3 : 1'],
        ['--text', '#4A3B42', 'Chữ nội dung', '10,1 : 1'],
        ['--muted', '#9C8890', 'Chữ phụ cỡ lớn, nét trang trí', '3,2 : 1'],
        ['--muted-strong', '#7A6670', 'Bổ sung: chữ phụ cỡ nhỏ', '5,1 : 1'],
        ['--blush-50', '#FFF8FA', 'Nền trang', '–'],
        ['--blush-100', '#FCEBF1', 'Nền section xen kẽ, sidebar admin', '–'],
        ['--blush-200', '#F6CFDD', 'Hover, viền, overlay', '–'],
        ['--blush-400', '#E39BB6', 'Badge SALE, tim, gạch chân', '–'],
        ['--rose-deep', '#B85C80', 'Giá sale, trạng thái active', '4,1 : 1'],
        ['--rose-ink', '#9E4A6C', 'Bổ sung: chữ lỗi, sắp hết hàng', '5,5 : 1'],
        ['--cream', '#FBF6F0', 'Nền card, lookbook', '–'],
        ['--sage', '#A9C2AB', 'Còn hàng, thành công', '–'],
        ['--sage-ink', '#4E7353', 'Bổ sung: chữ "Còn hàng"', '5,1 : 1'],
        ['--line', '#EADDE2', 'Đường kẻ mảnh 1px', '–'],
    ];
@endphp

@section('content')
    <section class="page-section container-bloom">
        <header class="page-header">
            <p class="eyebrow">Bloomie · Soft Editorial</p>
            <h1 class="page-title" data-split="load">Design <em>system</em></h1>
            <p class="lead-text">Hồng pastel là "không khí": nền, hover, badge, lớp phủ ảnh. Chữ và nút chính dùng tông ca cao đậm để giữ độ tương phản sang trọng.</p>
        </header>

        {{-- 01. Màu --}}
        <section class="ds-section">
            <div class="section-head">
                <span class="section-head__index">01</span>
                <h2 class="section-head__title">Màu sắc</h2>
            </div>
            <div class="ds-grid">
                @foreach ($swatches as [$token, $hex, $usage, $contrast])
                    <div class="ds-swatch">
                        <div class="ds-swatch__color" style="--swatch: {{ $hex }}"></div>
                        <div class="ds-swatch__meta">
                            <strong>{{ $token }}</strong>
                            <span>{{ $hex }} · tương phản {{ $contrast }}</span>
                            <span class="text-muted-strong">{{ $usage }}</span>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- 02. Chữ --}}
        <section class="ds-section">
            <div class="section-head">
                <span class="section-head__index">02</span>
                <h2 class="section-head__title">Chữ</h2>
            </div>
            <p class="eyebrow">Hero · Playfair Display · clamp(2.8rem, 7vw, 6.5rem)</p>
            <p class="display-hero">Mùa hè <em>dịu dàng</em></p>
            <div class="ds-type">
                <h1>Tiêu đề H1 · <em>nghiêng nhấn</em></h1>
                <h2>Tiêu đề H2 · Hàng mới về</h2>
                <h3>Tiêu đề H3 · Chân váy xếp ly</h3>
                <p class="lead-text">Đoạn dẫn: Bloomie mang đến những thiết kế nữ tính, thanh lịch cho cô gái hiện đại.</p>
                <p>Nội dung · Be Vietnam Pro 16px · Chiếc sơ mi lụa mềm rủ với nơ buộc ở cổ, điểm nhấn nữ tính cho những ngày đi làm.</p>
                <p class="eyebrow">Nhãn · in hoa · 12px · giãn chữ .15em</p>
            </div>
        </section>

        {{-- 03. Nút --}}
        <section class="ds-section">
            <div class="section-head">
                <span class="section-head__index">03</span>
                <h2 class="section-head__title">Nút &amp; liên kết</h2>
            </div>
            <div class="ds-row">
                <button type="button" class="btn-bloom">Nút chính</button>
                <button type="button" class="btn-bloom btn-bloom--outline">Nút phụ</button>
                <button type="button" class="btn-bloom btn-bloom--sm">Nút nhỏ</button>
                <button type="button" class="btn-bloom" data-demo-loading>Bấm để thử loading</button>
                <button type="button" class="btn-bloom" disabled>Đã khóa</button>
                <a href="#" class="link-underline">Xem tất cả</a>
                <button type="button" class="icon-btn" aria-label="Yêu thích"><i class="bi bi-heart" aria-hidden="true"></i></button>
            </div>
            <div class="ds-dark">
                <button type="button" class="btn-bloom btn-bloom--light">Nút trên nền tối</button>
                <button type="button" class="btn-bloom btn-bloom--ghost-light">Nút viền sáng</button>
            </div>
        </section>

        {{-- 04. Form --}}
        <section class="ds-section">
            <div class="section-head">
                <span class="section-head__index">04</span>
                <h2 class="section-head__title">Form</h2>
            </div>
            <div class="form-grid">
                <x-input name="ds_name" label="Họ tên" placeholder="Nguyễn Ngọc Lan Anh" required />
                <x-input name="ds_email" type="email" label="Email" value="khach@bloomie" error="Email không đúng định dạng email." />
                <x-input name="ds_password" type="password" label="Mật khẩu" help="Tối thiểu 8 ký tự." />
                <div class="field">
                    <label for="ds-select" class="form-label">Sắp xếp</label>
                    <select id="ds-select" class="form-select">
                        <option>Mới nhất</option>
                        <option>Giá tăng dần</option>
                        <option>Giá giảm dần</option>
                    </select>
                </div>
                <div class="form-grid__full">
                    <x-input name="ds_note" type="textarea" label="Ghi chú" rows="3" placeholder="Giao giờ hành chính giúp mình nhé" />
                </div>
                <div class="form-grid__full">
                    <p class="form-label">Chọn size (dùng cho trang chi tiết ở GĐ3)</p>
                    <div class="ds-row">
                        @foreach (['S', 'M', 'L', 'XL'] as $size)
                            <label class="choice-chip">
                                <input type="radio" name="ds_size" value="{{ $size }}" @checked($size === 'M') @disabled($size === 'XL')>
                                <span>{{ $size }}</span>
                            </label>
                        @endforeach
                        <span class="color-dot" style="--dot: #F6CFDD" title="Hồng phấn"></span>
                        <span class="color-dot" style="--dot: #F3E9DC" title="Kem"></span>
                        <span class="color-dot" style="--dot: #1F1A1C" title="Đen"></span>
                    </div>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="ds-check" checked>
                    <label class="form-check-label" for="ds-check">Ghi nhớ đăng nhập</label>
                </div>
            </div>
        </section>

        {{-- 05. Nhãn, giá, trạng thái --}}
        <section class="ds-section">
            <div class="section-head">
                <span class="section-head__index">05</span>
                <h2 class="section-head__title">Nhãn, giá &amp; trạng thái</h2>
            </div>
            <div class="ds-row">
                <span class="badge-tag badge-tag--new">New</span>
                <span class="badge-tag badge-tag--sale">-30%</span>
                <span class="stock-note stock-note--in"><i class="bi bi-check2" aria-hidden="true"></i> Còn hàng</span>
                <span class="stock-note stock-note--low"><i class="bi bi-exclamation-circle" aria-hidden="true"></i> Chỉ còn 3 sản phẩm</span>
            </div>
            <div class="ds-row mt-3">
                <x-price :price="690000" :sale-price="549000" show-percent />
                <x-price :price="459000" />
            </div>
            <div class="ds-row mt-3">
                @foreach (\App\Enums\OrderStatus::cases() as $status)
                    <x-status-badge :status="$status" />
                @endforeach
            </div>
        </section>

        {{-- 06. Thông báo --}}
        <section class="ds-section">
            <div class="section-head">
                <span class="section-head__index">06</span>
                <h2 class="section-head__title">Thông báo</h2>
            </div>
            <div class="ds-stack">
                <x-alert type="success">Đã lưu thông tin hồ sơ.</x-alert>
                <x-alert type="error" dismissible>Mã giảm giá đã hết lượt sử dụng.</x-alert>
                <x-alert type="warning">Đơn hàng chưa đủ 300.000₫ để dùng mã BLOOMIE10.</x-alert>
                <x-alert type="info">Đơn từ 499.000₫ được miễn phí giao hàng.</x-alert>
            </div>
            <div class="ds-row mt-4">
                <button type="button" class="btn-bloom btn-bloom--outline btn-bloom--sm" data-demo-toast="success">Toast thành công</button>
                <button type="button" class="btn-bloom btn-bloom--outline btn-bloom--sm" data-demo-toast="error">Toast lỗi</button>
                <button type="button" class="btn-bloom btn-bloom--outline btn-bloom--sm" data-demo-toast="info">Toast thông tin</button>
                <form action="{{ url()->current() }}" method="GET" data-confirm="Sản phẩm sẽ bị xóa khỏi giỏ hàng." data-confirm-title="Xóa sản phẩm?" data-confirm-button="Xóa">
                    <button type="submit" class="btn-bloom btn-bloom--sm">Hộp xác nhận</button>
                </form>
            </div>
        </section>

        {{-- 07. Trạng thái trống --}}
        <section class="ds-section">
            <div class="section-head">
                <span class="section-head__index">07</span>
                <h2 class="section-head__title">Trạng thái trống</h2>
            </div>
            <x-empty-state icon="bi-heart" title="Chưa có sản phẩm yêu thích" :action-url="route('products.index')" action-label="Khám phá ngay">
                Bấm vào biểu tượng trái tim trên sản phẩm để lưu lại những món bạn thích nhé.
            </x-empty-state>
        </section>

        {{-- 08. Chuyển động --}}
        <section class="ds-section">
            <div class="section-head">
                <span class="section-head__index">08</span>
                <h2 class="section-head__title" data-split>Chuyển động khi <em>cuộn tới</em></h2>
            </div>
            <div class="ds-motion">
                <div class="ds-motion__item" data-reveal><p class="eyebrow">data-reveal</p><p>Trượt lên và hiện dần</p></div>
                <div class="ds-motion__item" data-reveal="fade"><p class="eyebrow">data-reveal="fade"</p><p>Chỉ hiện dần</p></div>
                <figure class="ds-motion__image" data-reveal="image">
                    <img src="{{ brand_image('images/hero/editorial-2.jpg', 'bloomie-editorial-2', 700, 875) }}" alt="Ảnh minh họa hiệu ứng mở màn" width="700" height="875" loading="lazy">
                </figure>
            </div>
            <p class="eyebrow mt-5">data-reveal-stagger · các thẻ hiện lần lượt cách nhau 0,08 giây</p>
            <div class="ds-cards" data-reveal-stagger>
                @foreach (['Áo', 'Váy/Đầm', 'Chân váy', 'Áo khoác'] as $label)
                    <div class="ds-card">{{ $label }}</div>
                @endforeach
            </div>
            <p class="eyebrow mt-5">Skeleton tông hồng · dùng khi chờ lọc sản phẩm bằng AJAX (GĐ3)</p>
            <div class="ds-cards">
                @for ($index = 0; $index < 4; $index++)
                    <div>
                        <div class="skeleton ds-skeleton-image"></div>
                        <div class="skeleton ds-skeleton-line"></div>
                        <div class="skeleton ds-skeleton-line ds-skeleton-line--short"></div>
                    </div>
                @endfor
            </div>
        </section>
    </section>
@endsection

@push('scripts')
    <script>
        // Script riêng của trang mẫu: chờ app.js (defer) chạy xong mới dùng window.Bloomie
        document.addEventListener('DOMContentLoaded', () => {
            const messages = {
                success: 'Đã thêm Đầm lụa hai dây vào giỏ hàng.',
                error: 'Size M màu Hồng phấn vừa hết hàng.',
                info: 'Đơn từ 499.000₫ được miễn phí giao hàng.',
            };

            document.querySelectorAll('[data-demo-toast]').forEach((button) => {
                button.addEventListener('click', () => window.Bloomie.toast(messages[button.dataset.demoToast], button.dataset.demoToast));
            });

            document.querySelectorAll('[data-demo-loading]').forEach((button) => {
                button.addEventListener('click', () => {
                    window.Bloomie.setLoading(button, true);
                    setTimeout(() => window.Bloomie.setLoading(button, false), 1500);
                });
            });
        });
    </script>
@endpush
