{{--
    Trang thanh toán /thanh-toan (cần đăng nhập) · [TV3]
    Cột trái: form người nhận (điền sẵn từ hồ sơ) + phương thức thanh toán. Cột phải: tóm tắt giỏ (client.cart._content,
    view 'checkout') có ô mã giảm giá và nút "Đặt hàng". Form KHÔNG gửi giá: OrderService tính lại toàn bộ tiền.
--}}
@extends('layouts.app')

@section('title', 'Thanh toán')
@section('meta_description', 'Điền thông tin nhận hàng và chọn phương thức thanh toán cho đơn hàng Bloomie.')

@push('meta')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="page-section container-bloom checkout">
        @include('client.checkout._steps', ['current' => 2])

        <header class="page-header">
            <h1 class="page-title" data-split="load">Thanh <em>toán</em></h1>
        </header>

        {{-- Lỗi từ OrderService (hết hàng ngay lúc đặt...) liệt kê đủ mọi dòng có vấn đề để khách sửa một lượt --}}
        @if ($errors->has('cart'))
            <x-alert type="error" class="checkout__alert">
                <strong>Chưa đặt được hàng:</strong>
                <ul class="checkout__problems">
                    @foreach ($errors->get('cart') as $problem)
                        <li>{{ $problem }}</li>
                    @endforeach
                </ul>
                Bloomie đã cập nhật lại giỏ hàng, bạn xem lại rồi bấm "Đặt hàng" lần nữa nhé.
            </x-alert>
        @endif

        <div class="checkout__layout">
            <form id="checkoutForm" method="POST" action="{{ route('checkout.store') }}" class="checkout__form" novalidate>
                @csrf

                <div class="bloom-card">
                    <h2 class="card-title">Thông tin nhận hàng</h2>
                    <p class="card-subtitle">Điền sẵn từ hồ sơ của bạn. Giao tới địa chỉ khác thì sửa trực tiếp ở đây.</p>

                    <div class="form-grid">
                        <x-input name="receiver_name" label="Họ tên người nhận" :value="$user->name" required autocomplete="name" />
                        <x-input name="phone" type="tel" label="Số điện thoại" :value="$user->phone" required autocomplete="tel" inputmode="tel" placeholder="0912345678" />
                        <div class="form-grid__full">
                            <x-input name="address" label="Địa chỉ nhận hàng" :value="$user->address" required autocomplete="street-address" placeholder="Số nhà, đường, phường/xã, tỉnh/thành" />
                        </div>
                        <div class="form-grid__full">
                            <x-input name="note" type="textarea" label="Ghi chú cho đơn hàng" rows="3" maxlength="500" placeholder="VD: Giao giờ hành chính, gọi trước khi giao" />
                        </div>
                    </div>
                </div>

                <div class="bloom-card">
                    <h2 class="card-title">Phương thức thanh toán</h2>
                    <p class="card-subtitle">Bloomie chưa thu thêm phí nào cho cả hai cách thanh toán.</p>

                    <fieldset class="payment-options">
                        <legend class="visually-hidden">Chọn phương thức thanh toán</legend>
                        @foreach ($paymentMethods as $method)
                            <label class="payment-option">
                                <input type="radio" name="payment_method" value="{{ $method->value }}" @checked(old('payment_method', 'cod') === $method->value)>
                                <span class="payment-option__box">
                                    <i class="bi {{ $method->icon() }} payment-option__icon" aria-hidden="true"></i>
                                    <span class="payment-option__text">
                                        <strong>{{ $method->label() }}</strong>
                                        <small>{{ $method->description() }}</small>
                                    </span>
                                </span>
                            </label>
                        @endforeach
                    </fieldset>
                    @error('payment_method')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </div>
            </form>

            <aside class="checkout__summary" aria-label="Tóm tắt đơn hàng">
                <div class="bloom-card" data-cart-content data-cart-view="checkout">
                    @include('client.cart._content', ['cart' => $cart, 'view' => 'checkout'])
                </div>
            </aside>
        </div>
    </section>
@endsection
