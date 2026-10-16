{{--
    Trang giỏ hàng /gio-hang · [TV3]
    Nội dung là client.cart._content (view 'page'); sửa số lượng, xóa, áp mã đều qua cart.js mà không tải lại trang.
--}}
@extends('layouts.app')

@section('title', 'Giỏ hàng')
@section('meta_description', 'Xem lại sản phẩm đã chọn, áp mã giảm giá và thanh toán đơn hàng tại Bloomie.')

@push('meta')
    {{-- Trang riêng của từng khách, không cho Google lập chỉ mục --}}
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="page-section container-bloom">
        <x-breadcrumb :items="['Giỏ hàng' => null]" />
        @include('client.checkout._steps', ['current' => 1])

        <header class="page-header">
            <h1 class="page-title" data-split="load">Giỏ <em>hàng</em></h1>
        </header>

        <div data-cart-content data-cart-view="page">
            @include('client.cart._content', ['cart' => $cart, 'view' => 'page'])
        </div>
    </section>
@endsection
