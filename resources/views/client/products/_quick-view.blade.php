{{--
    Nội dung khung xem nhanh, ProductController@quickView trả HTML này cho product.js chèn vào modal · [TV2]
--}}
<div class="quick-view">
    <div class="quick-view__gallery">
        @foreach ($product->images->take(2) as $image)
            <img src="{{ $image->url }}" alt="{{ $product->name }}, ảnh {{ $loop->iteration }}" width="600" height="800">
        @endforeach
    </div>

    <div class="quick-view__info">
        <p class="eyebrow">Xem nhanh</p>
        <h2 class="quick-view__name" id="quickViewTitle">{{ $product->name }}</h2>
        <x-price :price="$product->price" :sale-price="$product->sale_price" show-percent class="quick-view__price" />
        <p class="quick-view__desc">{{ \Illuminate\Support\Str::limit($product->description, 170) }}</p>

        @include('client.products._variant-picker', ['product' => $product, 'context' => 'quick'])

        <a href="{{ route('products.show', $product) }}" class="link-underline quick-view__more">Xem chi tiết sản phẩm</a>
    </div>
</div>
