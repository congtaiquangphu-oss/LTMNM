{{--
    <x-product-card :product="$product" /> · [TV2]
    Bắt buộc nạp sẵn $product->images và $product->variants (ProductCatalogService::CARD_RELATIONS),
    nếu không mỗi thẻ sẽ tự truy vấn thêm (N+1 query, và Model::preventLazyLoading sẽ báo lỗi).
    - Ảnh tỉ lệ 3:4. Máy có chuột: rê vào thì ảnh thứ 2 hiện dần, thanh chọn size trượt lên từ đáy ảnh.
    - Bấm size: thêm biến thể (màu mặc định + size đó) vào giỏ qua Bloomie.cart.add() (GĐ4, product.js gọi).
    - Trái tim: Bloomie.wishlist.toggle() (GĐ4). Con mắt: xem nhanh trong modal, nội dung tải bằng fetch.
--}}
@props([
    'product',
    'eager' => false,
])

@php
    $hoverImage = $product->images->get(1)?->url;
    $colors = $product->variants->unique('color')->values();
    $quickVariants = $product->quickAddVariants();
    $defaultColor = $product->defaultColor();
    $inStock = $product->isInStock();
    $isWishlisted = in_array($product->id, wishlist_product_ids(), true);
    $productUrl = route('products.show', $product);
@endphp

<article {{ $attributes->class(['product-card', 'is-sold-out' => ! $inStock]) }}>
    <div class="product-card__media">
        {{-- Link ảnh trùng với link tên bên dưới nên ẩn khỏi bàn phím và trình đọc màn hình, tránh đọc 2 lần --}}
        <a href="{{ $productUrl }}" class="product-card__image-link" tabindex="-1" aria-hidden="true">
            <img src="{{ $product->thumbnail_url }}" alt="{{ $product->name }}" class="product-card__image product-card__image--main" width="600" height="800" @unless ($eager) loading="lazy" @endunless>
            @if ($hoverImage)
                <img src="{{ $hoverImage }}" alt="" class="product-card__image product-card__image--hover" width="600" height="800" loading="lazy">
            @endif
        </a>

        <div class="product-card__badges">
            @if (! $inStock)
                <span class="badge-tag">Hết hàng</span>
            @elseif ($product->is_on_sale)
                <span class="badge-tag badge-tag--sale">-{{ $product->discount_percent }}%</span>
            @endif
            @if ($product->is_new)
                <span class="badge-tag badge-tag--new">New</span>
            @endif
        </div>

        <div class="product-card__actions">
            <button type="button" class="product-card__icon {{ $isWishlisted ? 'is-active' : '' }}" data-wishlist-toggle data-product-id="{{ $product->id }}" aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}" aria-label="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}: {{ $product->name }}">
                <i class="bi {{ $isWishlisted ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
            </button>
            <button type="button" class="product-card__icon product-card__icon--quick" data-quick-view="{{ route('api.products.quick-view', $product) }}" aria-label="Xem nhanh: {{ $product->name }}">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>

        @if ($inStock && $quickVariants->isNotEmpty())
            <div class="product-card__quick">
                <p class="product-card__quick-label">Thêm nhanh · {{ $defaultColor }}</p>
                <div class="product-card__sizes">
                    @foreach ($quickVariants as $variant)
                        <button type="button" class="product-card__size" data-add-to-cart data-variant-id="{{ $variant->id }}" @disabled($variant->stock < 1) aria-label="Thêm size {{ $variant->size }}, màu {{ $variant->color }} vào giỏ">{{ $variant->size }}</button>
                    @endforeach
                </div>
            </div>
        @endif
    </div>

    <div class="product-card__body">
        <h3 class="product-card__name"><a href="{{ $productUrl }}">{{ $product->name }}</a></h3>
        <x-price :price="$product->price" :sale-price="$product->sale_price" class="product-card__price" />
        <ul class="product-card__colors" aria-label="Màu có sẵn">
            @foreach ($colors as $variant)
                <li>
                    <span class="color-dot" style="--dot: {{ $variant->color_hex }}" title="{{ $variant->color }}"></span>
                    <span class="visually-hidden">{{ $variant->color }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</article>
