{{--
    Ô tìm kiếm toàn màn hình, mở bằng biểu tượng kính lúp trên header (search.js) · [TV2]
    Gõ từ 2 ký tự: gợi ý sản phẩm (ảnh, tên, giá) qua API, chờ khách ngừng gõ 300ms mới gọi.
    Enter: sang trang /san-pham?q=... với đầy đủ kết quả. Không có JS thì đây vẫn là form GET bình thường.
--}}
<div class="search-overlay" data-search-overlay data-suggest-url="{{ route('api.search.suggest') }}" role="dialog" aria-modal="true" aria-labelledby="searchOverlayTitle" hidden data-lenis-prevent>
    <div class="search-overlay__inner container-bloom">
        <div class="search-overlay__top">
            <p class="eyebrow" id="searchOverlayTitle">Tìm kiếm</p>
            <button type="button" class="icon-btn" data-search-close aria-label="Đóng tìm kiếm"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
        </div>

        <form action="{{ route('products.index') }}" method="GET" class="search-overlay__form" role="search">
            <label for="searchOverlayInput" class="visually-hidden">Từ khóa tìm kiếm</label>
            <input id="searchOverlayInput" type="search" name="q" placeholder="Bạn đang tìm gì hôm nay?" autocomplete="off" maxlength="100" data-search-input>
            <button type="submit" class="icon-btn" aria-label="Tìm kiếm"><i class="bi bi-search" aria-hidden="true"></i></button>
        </form>

        <div class="search-overlay__popular" data-search-popular>
            <p class="eyebrow">Tìm kiếm phổ biến</p>
            <div class="chip-nav">
                @foreach (config('home.popular_searches') as $term)
                    <a href="{{ route('products.index', ['q' => $term]) }}" class="chip">{{ $term }}</a>
                @endforeach
            </div>
        </div>

        <div class="search-overlay__results" data-search-results aria-live="polite" aria-busy="false"></div>
    </div>
</div>
