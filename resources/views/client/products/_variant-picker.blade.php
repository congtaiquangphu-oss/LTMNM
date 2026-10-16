{{--
    Chọn màu, size, số lượng và nút thêm vào giỏ · [TV2]
    Dùng ở trang chi tiết và trong khung xem nhanh. product.js đọc data-variants (JSON) để:
    khóa size hết hàng của màu đang chọn, hiện "Chỉ còn N sản phẩm", giới hạn số lượng theo tồn kho.
    Cần nạp sẵn $product->variants.
--}}
@php
    $context ??= 'page';
    $pickerId = "picker-{$product->id}-{$context}";
    $colorOptions = $product->variants->unique('color')->values();
    $defaultColor = $product->defaultColor();
    $sizeOptions = $product->variants->pluck('size')->unique()
        ->sortBy(fn (string $size): int|false => array_search($size, \App\Models\ProductVariant::SIZES, true))
        ->values();
    $variantData = $product->variants->map(fn (\App\Models\ProductVariant $variant): array => [
        'id' => $variant->id,
        'size' => $variant->size,
        'color' => $variant->color,
        'stock' => $variant->stock,
    ])->values();
    $inStock = $product->isInStock();
    $isWishlisted = in_array($product->id, wishlist_product_ids(), true);
@endphp

<div class="variant-picker" data-variant-picker data-variants='@json($variantData)' data-low-stock="{{ \App\Models\ProductVariant::LOW_STOCK_THRESHOLD }}">
    <fieldset class="variant-picker__group">
        <legend class="variant-picker__legend">Màu sắc: <strong data-selected-color>{{ $defaultColor }}</strong></legend>
        <div class="variant-picker__options">
            @foreach ($colorOptions as $variant)
                <label class="swatch-option swatch-option--lg" title="{{ $variant->color }}">
                    <input type="radio" name="{{ $pickerId }}-color" value="{{ $variant->color }}" @checked($variant->color === $defaultColor) data-color-input>
                    <span class="swatch-option__dot" style="--dot: {{ $variant->color_hex }}"></span>
                    <span class="visually-hidden">{{ $variant->color }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <fieldset class="variant-picker__group" data-size-group>
        <legend class="variant-picker__legend">
            Size: <strong data-selected-size>Chưa chọn</strong>
            <a href="{{ route('pages.size-guide') }}" class="variant-picker__guide" target="_blank" rel="noopener">Hướng dẫn chọn size</a>
        </legend>
        <div class="variant-picker__options">
            @foreach ($sizeOptions as $size)
                <label class="choice-chip">
                    <input type="radio" name="{{ $pickerId }}-size" value="{{ $size }}" data-size-input>
                    <span>{{ $size }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <p class="stock-note" data-stock-note aria-live="polite"></p>

    <div class="variant-picker__buy">
        <div class="qty-stepper" data-qty>
            <button type="button" data-qty-minus aria-label="Giảm số lượng"><i class="bi bi-dash" aria-hidden="true"></i></button>
            <input type="number" value="1" min="1" max="10" inputmode="numeric" aria-label="Số lượng" data-qty-input>
            <button type="button" data-qty-plus aria-label="Tăng số lượng"><i class="bi bi-plus" aria-hidden="true"></i></button>
        </div>

        <button type="button" class="btn-bloom variant-picker__add" data-add-to-cart data-picker-add @disabled(! $inStock)>
            {{ $inStock ? 'Thêm vào giỏ' : 'Hết hàng' }}
        </button>

        <button type="button" class="icon-btn variant-picker__wish {{ $isWishlisted ? 'is-active' : '' }}" data-wishlist-toggle data-product-id="{{ $product->id }}" aria-pressed="{{ $isWishlisted ? 'true' : 'false' }}" aria-label="{{ $isWishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích' }}: {{ $product->name }}">
            <i class="bi {{ $isWishlisted ? 'bi-heart-fill' : 'bi-heart' }}" aria-hidden="true"></i>
        </button>
    </div>
</div>
