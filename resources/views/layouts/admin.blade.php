<!DOCTYPE html>
{{--
    Layout trang quản trị: gọn, nhanh, chuyển động tối thiểu · [TV4]
    Trang con: @extends('layouts.admin') + @section('title'), @section('page_title'), @section('page_actions') (nút bên phải tiêu đề), @section('content').
    $pendingOrdersCount, $unreadContactsCount do View Composer trong AppServiceProvider gửi sang.
--}}
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Tổng quan') · Quản trị {{ config('shop.name') }}</title>

    @include('partials.view-transition-guard')

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">

    @include('partials.vendor-styles')
    <link rel="stylesheet" href="{{ versioned_asset('css/app.css') }}">
    <link rel="stylesheet" href="{{ versioned_asset('css/admin.css') }}">
    @stack('styles')

    @include('partials.vendor-scripts', ['withMotion' => false])
    <script src="{{ versioned_asset('js/app.js') }}" defer></script>
    @stack('scripts')
    {{-- Đặt SAU stack scripts: trang Tổng quan đẩy Chart.js vào stack, admin.js cần Chart.js đã chạy xong (defer chạy đúng thứ tự) --}}
    <script src="{{ versioned_asset('js/admin.js') }}" defer></script>
</head>
<body class="admin-body">
    <a href="#main-content" class="skip-link">Bỏ qua menu, tới nội dung chính</a>

    <div class="admin-shell">
        @include('admin.partials.sidebar')

        <div class="admin-main">
            @include('admin.partials.topbar')

            <main id="main-content" class="admin-content" tabindex="-1">
                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.toasts')
    @stack('modals')
</body>
</html>
