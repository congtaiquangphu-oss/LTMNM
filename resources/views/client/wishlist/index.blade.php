{{--
    Sản phẩm yêu thích /yeu-thich · [TV3]
    Dùng lại <x-product-card> của TV2. Bấm trái tim để bỏ thì wishlist.js làm mờ rồi gỡ thẻ khỏi lưới.
--}}
@extends('layouts.app')

@section('title', 'Sản phẩm yêu thích')
@section('meta_description', 'Những món đồ bạn đã thả tim tại Bloomie.')

@push('meta')
    <meta name="robots" content="noindex">
@endpush

@section('content')
    <section class="page-section container-bloom">
        <header class="page-header">
            <p class="eyebrow">Tài khoản</p>
            <h1 class="page-title" data-split="load">Sản phẩm <em>yêu thích</em></h1>
        </header>

        <div class="account-layout">
            @include('partials.account-nav')

            <div class="account-content" data-wishlist-page>
                @if ($products->isEmpty())
                    <x-empty-state icon="bi-heart" title="Chưa có sản phẩm yêu thích" :action-url="route('products.index')" action-label="Khám phá ngay">
                        Bấm vào biểu tượng trái tim trên sản phẩm để lưu lại những món bạn thích nhé.
                    </x-empty-state>
                @else
                    <p class="wishlist__count">Bạn đang lưu <strong data-wishlist-total>{{ $products->total() }}</strong> sản phẩm.</p>

                    <div class="product-grid wishlist__grid" data-reveal-stagger>
                        @foreach ($products as $product)
                            <x-product-card :product="$product" />
                        @endforeach
                    </div>

                    {{ $products->links() }}
                @endif
            </div>
        </div>
    </section>
@endsection
