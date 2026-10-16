{{--
    Danh sách sản phẩm: /san-pham và /danh-muc/{slug} dùng chung view này · [TV2]
    Lọc bằng AJAX (filters.js): không tải lại trang, URL cập nhật bằng history.pushState nên copy link hay F5
    vẫn giữ bộ lọc. Không có JS thì form bộ lọc vẫn gửi GET bình thường.
--}}
@extends('layouts.app')

@section('title', $title)
@section('meta_description', $category
    ? "Bộ sưu tập {$category->name} của Bloomie: thiết kế nữ tính, thanh lịch, nhiều size và màu. Miễn phí giao hàng từ 499K."
    : 'Khám phá thời trang nữ Bloomie: đầm, áo, chân váy, set đồ, áo khoác, phụ kiện. Lọc theo size, màu, giá. Miễn phí giao hàng từ 499K.')

@push('scripts')
    <script src="{{ versioned_asset('js/filters.js') }}" defer></script>
@endpush

@php
    $breadcrumb = ['Sản phẩm' => $category ? route('products.index') : null];

    if ($category?->parent) {
        $breadcrumb[$category->parent->name] = route('categories.show', $category->parent->slug);
    }

    if ($category) {
        $breadcrumb[$category->name] = null;
    }

    // Chip điều hướng: danh mục gốc thì hiện các danh mục con, danh mục con thì hiện các danh mục cùng cấp
    $navParent = $category?->parent ?? $category;
    $navChildren = $navParent?->children ?? collect();
@endphp

@section('content')
    <section class="page-section listing container-bloom">
        <header class="listing__header">
            <x-breadcrumb :items="$breadcrumb" />
            <h1 class="page-title" data-split="load">{{ $title }}</h1>
            <p class="listing__count"><span data-listing-total>{{ $products->total() }}</span> sản phẩm</p>

            @if ($navChildren->isNotEmpty())
                <nav class="chip-nav" aria-label="Danh mục trong {{ $navParent->name }}">
                    <a href="{{ route('categories.show', $navParent->slug) }}" class="chip {{ $category?->id === $navParent->id ? 'is-active' : '' }}">Tất cả</a>
                    @foreach ($navChildren as $child)
                        <a href="{{ route('categories.show', $child->slug) }}" class="chip {{ $category?->id === $child->id ? 'is-active' : '' }}">{{ $child->name }}</a>
                    @endforeach
                </nav>
            @endif
        </header>

        <div class="listing__layout">
            {{-- offcanvas-lg: màn hình lớn là cột cố định bên trái, điện thoại thành bảng trượt từ trái --}}
            <aside class="listing__filters offcanvas-lg offcanvas-start" tabindex="-1" id="filterPanel" aria-labelledby="filterPanelTitle" data-lenis-prevent>
                <div class="offcanvas-header d-lg-none">
                    <h2 class="offcanvas-title" id="filterPanelTitle">Bộ lọc</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#filterPanel" aria-label="Đóng bộ lọc"></button>
                </div>
                <div class="offcanvas-body">
                    @include('client.products._filters')
                </div>
            </aside>

            <div class="listing__main">
                <div class="listing__toolbar">
                    <button class="btn-bloom btn-bloom--outline btn-bloom--sm d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#filterPanel" aria-controls="filterPanel">
                        <i class="bi bi-sliders" aria-hidden="true"></i> Bộ lọc
                    </button>

                    <label class="listing__sort">
                        <span>Sắp xếp</span>
                        {{-- form="filterForm": select nằm ngoài thẻ <form> nhưng vẫn thuộc form bộ lọc --}}
                        <select name="sort" form="filterForm" class="form-select" data-filter-control>
                            @foreach (\App\Services\ProductCatalogService::SORTS as $value => $label)
                                <option value="{{ $value }}" @selected($filters['sort'] === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </label>

                    <div class="grid-toggle d-none d-md-flex" role="group" aria-label="Số cột hiển thị">
                        @foreach ([2, 3, 4] as $columns)
                            <button type="button" class="grid-toggle__btn" data-grid-cols="{{ $columns }}" aria-pressed="false" aria-label="{{ $columns }} cột">
                                @for ($bar = 0; $bar < $columns; $bar++)
                                    <span></span>
                                @endfor
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="listing__results" data-product-results aria-live="polite" aria-busy="false">
                    @include('client.products._results')
                </div>
            </div>
        </div>
    </section>
@endsection
