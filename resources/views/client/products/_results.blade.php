{{--
    Phần kết quả: chip bộ lọc đang áp dụng + lưới sản phẩm + phân trang · [TV2]
    Dùng ở 2 nơi: lần tải trang đầu (index.blade.php) và API lọc AJAX (ProductController@filter trả HTML này).
--}}
@if ($activeFilters !== [])
    <div class="active-filters" aria-label="Bộ lọc đang áp dụng">
        @foreach ($activeFilters as $chip)
            <a href="{{ $chip['url'] }}" class="chip chip--removable" aria-label="Bỏ lọc {{ $chip['label'] }}">
                {{ $chip['label'] }} <i class="bi bi-x" aria-hidden="true"></i>
            </a>
        @endforeach
        <a href="{{ $pageUrl }}" class="link-underline">Xóa tất cả</a>
    </div>
@endif

@if ($products->isEmpty())
    <x-empty-state icon="bi-search-heart" title="Không tìm thấy sản phẩm phù hợp" :action-url="$pageUrl" action-label="Xóa bộ lọc">
        Bạn thử bỏ bớt điều kiện lọc hoặc tìm với từ khóa khác nhé.
    </x-empty-state>
@else
    <div class="product-grid" data-product-grid data-reveal-stagger>
        @foreach ($products as $product)
            <x-product-card :product="$product" />
        @endforeach
    </div>

    <div class="listing__pagination" data-filter-pagination>
        {{ $products->onEachSide(1)->links() }}
    </div>
@endif
