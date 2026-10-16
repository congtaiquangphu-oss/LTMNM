{{--
    Form bộ lọc · [TV2]
    action luôn là /san-pham: không có JS thì gửi GET, ProductController@index tự chuyển sang /danh-muc/{slug}.
    Có JS (filters.js): đổi danh mục thì sang trang danh mục đó; đổi giá, size, màu, sắp xếp thì lọc bằng AJAX.
--}}
@php
    $activeRoot = $category?->parent ?? $category;
@endphp

<form id="filterForm" class="filters" action="{{ route('products.index') }}" method="GET"
      data-filter-form
      data-api-url="{{ route('api.products.filter') }}"
      data-page-url="{{ $pageUrl }}">

    @if ($filters['q'] !== null)
        <input type="hidden" name="q" value="{{ $filters['q'] }}">
    @endif

    <fieldset class="filters__group">
        <legend class="filters__title">Danh mục</legend>
        <ul class="filters__list">
            <li>
                <label class="filters__option">
                    <input type="radio" name="category" value="" data-url="{{ route('products.index') }}" @checked($category === null)>
                    <span>Tất cả sản phẩm</span>
                </label>
            </li>
            @foreach ($categories as $root)
                <li>
                    <label class="filters__option">
                        <input type="radio" name="category" value="{{ $root->slug }}" data-url="{{ route('categories.show', $root->slug) }}" @checked($category?->id === $root->id)>
                        <span>{{ $root->name }}</span>
                    </label>

                    {{-- Chỉ mở danh mục con của nhánh đang xem để cột lọc không quá dài --}}
                    @if ($activeRoot?->id === $root->id && $root->children->isNotEmpty())
                        <ul class="filters__sublist">
                            @foreach ($root->children as $child)
                                <li>
                                    <label class="filters__option">
                                        <input type="radio" name="category" value="{{ $child->slug }}" data-url="{{ route('categories.show', $child->slug) }}" @checked($category?->id === $child->id)>
                                        <span>{{ $child->name }}</span>
                                    </label>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </li>
            @endforeach
        </ul>
    </fieldset>

    <fieldset class="filters__group">
        <legend class="filters__title">Mức giá</legend>
        <ul class="filters__list">
            <li>
                <label class="filters__option">
                    <input type="radio" name="price" value="" @checked($filters['price'] === null) data-filter-control>
                    <span>Tất cả mức giá</span>
                </label>
            </li>
            @foreach ($priceRanges as $key => $range)
                <li>
                    <label class="filters__option">
                        <input type="radio" name="price" value="{{ $key }}" @checked($filters['price'] === $key) data-filter-control>
                        <span>{{ $range['label'] }}</span>
                    </label>
                </li>
            @endforeach
        </ul>
    </fieldset>

    <fieldset class="filters__group">
        <legend class="filters__title">Size</legend>
        <div class="filters__chips">
            @foreach ($sizes as $size)
                <label class="choice-chip">
                    <input type="checkbox" name="sizes[]" value="{{ $size }}" @checked(in_array($size, $filters['sizes'], true)) data-filter-control>
                    <span>{{ $size }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <fieldset class="filters__group">
        <legend class="filters__title">Màu sắc</legend>
        <div class="filters__swatches">
            @foreach ($colors as $color)
                <label class="swatch-option" title="{{ $color->color }}">
                    <input type="checkbox" name="colors[]" value="{{ $color->color }}" @checked(in_array($color->color, $filters['colors'], true)) data-filter-control>
                    <span class="swatch-option__dot" style="--dot: {{ $color->color_hex }}"></span>
                    <span class="swatch-option__label">{{ $color->color }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>

    <fieldset class="filters__group">
        <legend class="visually-hidden">Khuyến mãi</legend>
        <label class="filters__toggle">
            <input type="checkbox" class="form-check-input" name="sale" value="1" @checked($filters['sale']) data-filter-control>
            <span>Chỉ hiện sản phẩm đang giảm giá</span>
        </label>
    </fieldset>

    <div class="filters__actions">
        <button type="submit" class="btn-bloom btn-bloom--block" data-filter-apply>Xem kết quả</button>
        <a href="{{ $pageUrl }}" class="link-underline" data-filter-reset>Xóa bộ lọc</a>
    </div>
</form>
