<!DOCTYPE html>
{{--
    Layout gốc của mọi trang khách hàng · [TV1 dựng khung, TV2 phụ trách giao diện]
    Trang con dùng: @extends('layouts.app') rồi khai báo các @section:
      title, meta_description (SEO riêng từng trang), body_class (VD "has-hero"), content;
      og_type, og_image (trang chi tiết sản phẩm); @push('styles'), @push('scripts'), @push('modals').
--}}
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    {{-- GĐ4 · TV3: đường dẫn API cho cart.js, wishlist.js sinh từ tên route, không viết cứng URL trong JS.
         __ID__ là chỗ JS thay bằng id biến thể / id sản phẩm.
         Mảng được gán vào biến trước rồi mới in ra JSON: viết thẳng mảng nhiều dòng trong lệnh in JSON của Blade
         thì Blade tách sai tham số. Lưu ý: không gõ tên lệnh Blade (có ký tự a-còng) trong chú thích,
         vì Blade xử lý khối lệnh trước khi bỏ chú thích. --}}
    @php
        $apiRoutes = [
            'cart' => route('api.cart.show'),
            'cartItem' => route('api.cart.update', ['variant' => '__ID__']),
            'coupon' => route('api.coupon.apply'),
            'wishlistToggle' => route('api.wishlist.toggle', ['product' => '__ID__']),
            'login' => route('login'),
        ];
    @endphp
    <script type="application/json" id="bloomie-routes">@json($apiRoutes)</script>

    @php($defaultDescription = 'Bloomie – thời trang nữ thanh lịch, nữ tính cho cô gái 18–30 tuổi. Miễn phí giao hàng từ 499K, đổi trả trong 7 ngày.')

    <title>
        @hasSection('title')
            @yield('title') | {{ config('shop.name') }}
        @else
            {{ config('shop.name') }} – {{ config('shop.slogan') }}
        @endif
    </title>
    <meta name="description" content="@yield('meta_description', $defaultDescription)">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta name="theme-color" content="#FFF8FA">

    {{-- Open Graph: ảnh, tiêu đề, mô tả khi chia sẻ link lên Facebook, Zalo --}}
    <meta property="og:site_name" content="{{ config('shop.name') }}">
    <meta property="og:locale" content="vi_VN">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('title', config('shop.name'))">
    <meta property="og:description" content="@yield('meta_description', $defaultDescription)">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="@yield('og_image', brand_image('images/og-default.jpg', 'bloomie-og', 1200, 630))">
    @stack('meta')

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

    @include('partials.motion-boot')
    @include('partials.vendor-styles')
    <link rel="stylesheet" href="{{ versioned_asset('css/app.css') }}">
    @stack('styles')

    @include('partials.vendor-scripts', ['withMotion' => true])
    <script src="{{ versioned_asset('js/app.js') }}" defer></script>
    <script src="{{ versioned_asset('js/motion.js') }}" defer></script>
    <script src="{{ versioned_asset('js/product.js') }}" defer></script>
    <script src="{{ versioned_asset('js/search.js') }}" defer></script>
    <script src="{{ versioned_asset('js/cart.js') }}" defer></script>
    <script src="{{ versioned_asset('js/wishlist.js') }}" defer></script>
    {{-- Script riêng của trang cũng phải có "defer" để chạy SAU các thư viện ở trên --}}
    @stack('scripts')
</head>
<body class="@yield('body_class')">
    <a href="#main-content" class="skip-link">Bỏ qua menu, tới nội dung chính</a>

    @include('partials.preloader')
    @include('partials.announcement-bar')
    @include('partials.header')
    @include('partials.mobile-menu')

    <main id="main-content" tabindex="-1">
        @yield('content')
    </main>

    @include('partials.footer')
    @include('partials.search-overlay')
    @include('partials.quick-view-modal')
    @include('partials.cart-drawer')
    @include('partials.toasts')
    @stack('modals')
</body>
</html>
