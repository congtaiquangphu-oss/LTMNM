{{--
    Trang chủ · [TV2] · đúng thứ tự mục 5.4 của đề:
    hero slideshow → danh mục nổi bật → 01 Hàng mới về → 02 Shop the look → Flash sale → 03 Bán chạy nhất → #BloomieGirls
    (thanh thông báo, header, bản tin, footer nằm trong layout).
--}}
@extends('layouts.app')

@section('title', 'Thời trang nữ dịu dàng')
@section('meta_description', 'Bloomie – thời trang nữ thanh lịch, nữ tính. Bộ sưu tập Thu Đông 2026 với váy lụa, blazer tweed, len mềm. Miễn phí giao hàng từ 499K.')
@section('body_class', 'has-hero')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11.2.10/swiper-bundle.min.css" integrity="sha384-gAPqlBuTCdtVcYt9ocMOYWrnBZ4XSL6q+4eXqwNycOr4iFczhNKtnYhF3NEXJM51" crossorigin="anonymous">
@endpush

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/swiper@11.2.10/swiper-bundle.min.js" integrity="sha384-2UI1PfnXFjVMQ7/ZDEF70CR943oH3v6uZrFQGGqJYlvhh4g6z6uVktxYbOlAczav" crossorigin="anonymous" defer></script>
    <script src="{{ versioned_asset('js/home.js') }}" defer></script>
@endpush

@php
    // Giá trị ban đầu của đồng hồ flash sale (hiện đúng ngay cả khi JS chưa chạy)
    $countdownParts = [
        'hours' => intdiv($flashSaleSecondsLeft, 3600),
        'minutes' => intdiv($flashSaleSecondsLeft % 3600, 60),
        'seconds' => $flashSaleSecondsLeft % 60,
    ];
    $countdownLabels = ['hours' => 'Giờ', 'minutes' => 'Phút', 'seconds' => 'Giây'];
@endphp

@section('content')
    {{-- 1. HERO: 3 ảnh chuyển mờ (Swiper fade) + zoom chậm (Ken Burns) + tiêu đề hiện từng dòng --}}
    <section class="hero" aria-label="Bộ sưu tập Thu Đông 2026">
        <div class="hero__slider swiper" data-hero-swiper data-captions='@json(collect($heroSlides)->pluck('caption'))'>
            <div class="swiper-wrapper">
                @foreach ($heroSlides as $slide)
                    <div class="swiper-slide hero__slide">
                        <img src="{{ brand_image($slide['image'], $slide['seed'], 1920, 1200) }}" alt="{{ $slide['caption'] }}" width="1920" height="1200" class="hero__image" @if ($loop->first) fetchpriority="high" @endif>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="hero__content container-bloom">
            <p class="eyebrow" data-reveal="fade">Bộ sưu tập Thu Đông 2026</p>
            <h1 class="display-hero" data-split="load">Mùa thu<br><em>dịu dàng</em></h1>
            <p class="hero__lead" data-reveal>{{ config('shop.slogan') }}. Lụa mềm, len mỏng và những đường cắt thanh lịch cho nhịp sống thành phố.</p>
            <div data-reveal>
                <a href="{{ route('products.index', ['sort' => 'newest']) }}" class="btn-bloom btn-bloom--light">Khám phá bộ sưu tập</a>
            </div>
        </div>

        <div class="hero__progress container-bloom" aria-hidden="true">
            <span class="hero__counter"><span data-hero-index>01</span> / {{ str_pad((string) count($heroSlides), 2, '0', STR_PAD_LEFT) }}</span>
            <span class="hero__bars">
                @foreach ($heroSlides as $slide)
                    <span class="hero__bar" data-hero-bar><span></span></span>
                @endforeach
            </span>
            <span class="hero__caption" data-hero-caption>{{ $heroSlides[0]['caption'] }}</span>
        </div>

        <a href="#featured-categories" class="scroll-cue">
            <span>Cuộn xuống</span>
            <span class="scroll-cue__line" aria-hidden="true"></span>
        </a>
    </section>

    {{-- 2. DANH MỤC NỔI BẬT: lưới bất đối xứng 1 ô lớn + 4 ô nhỏ --}}
    <section id="featured-categories" class="section container-bloom" aria-labelledby="featuredCategoriesTitle">
        <div class="section-head">
            <div>
                <p class="eyebrow">Mua sắm theo danh mục</p>
                <h2 id="featuredCategoriesTitle" class="section-head__title" data-split>Danh mục <em>nổi bật</em></h2>
            </div>
            <a href="{{ route('products.index') }}" class="link-underline">Tất cả sản phẩm</a>
        </div>

        <div class="category-mosaic" data-reveal-stagger>
            @foreach ($featuredCategories as $category)
                <a href="{{ route('categories.show', $category->slug) }}" class="category-tile {{ $loop->first ? 'category-tile--large' : '' }}">
                    <img src="{{ $category->image_url }}" alt="Danh mục {{ $category->name }}" width="800" height="1000" loading="lazy">
                    <span class="category-tile__label">
                        <span class="category-tile__count">{{ $category->products_count + $category->child_products_count }} sản phẩm</span>
                        <span class="category-tile__name">{{ $category->name }}</span>
                        <span class="category-tile__cta">Khám phá <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- 3. 01 — HÀNG MỚI VỀ: kéo ngang bằng chuột hoặc vuốt, thanh tiến trình thay cho chấm tròn --}}
    <section class="section section--tint" aria-labelledby="newArrivalsTitle">
        <div class="container-bloom">
            <div class="section-head">
                <span class="section-head__index">01</span>
                <h2 id="newArrivalsTitle" class="section-head__title" data-split>Hàng mới <em>về</em></h2>
                <div class="carousel-nav">
                    <button type="button" class="icon-btn carousel-nav__btn" data-carousel-prev aria-label="Sản phẩm trước"><i class="bi bi-arrow-left" aria-hidden="true"></i></button>
                    <button type="button" class="icon-btn carousel-nav__btn" data-carousel-next aria-label="Sản phẩm tiếp theo"><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
                </div>
            </div>

            <div class="swiper product-carousel" data-product-carousel>
                <div class="swiper-wrapper">
                    @foreach ($newArrivals as $product)
                        <div class="swiper-slide">
                            <x-product-card :product="$product" />
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="carousel-progress" data-carousel-progress></div>

            <div class="section-cta">
                <a href="{{ route('products.index', ['sort' => 'newest']) }}" class="btn-bloom btn-bloom--outline">Xem tất cả hàng mới</a>
            </div>
        </div>
    </section>

    {{-- 4. 02 — SHOP THE LOOK: ghim section, cuộn dọc làm các bộ phối đồ chạy ngang; chấm hotspot mở thẻ sản phẩm --}}
    <section class="lookbook" data-lookbook aria-labelledby="lookbookTitle">
        <div class="lookbook__viewport">
            <div class="lookbook__track" data-lookbook-track>
                <div class="lookbook__intro">
                    <span class="section-head__index">02</span>
                    <h2 id="lookbookTitle" class="lookbook__title">Shop <em>the look</em></h2>
                    <p class="lookbook__lead">Bấm vào chấm tròn trên ảnh để xem món đồ và thêm vào giỏ ngay.</p>
                    <p class="lookbook__hint" aria-hidden="true"><i class="bi bi-mouse"></i> Cuộn để xem tiếp</p>
                </div>

                @foreach ($looks as $lookIndex => $look)
                    <figure class="look">
                        <div class="look__media">
                            <img src="{{ brand_image($look['image'], $look['seed'], 1000, 1250) }}" alt="Bộ phối đồ {{ $look['title'] }}" width="1000" height="1250" loading="lazy">

                            @foreach ($look['hotspots'] as $spotIndex => $spot)
                                @php($cardId = "look-{$lookIndex}-spot-{$spotIndex}")
                                <button type="button" class="hotspot" style="--x: {{ $spot['x'] }}%; --y: {{ $spot['y'] }}%" data-hotspot aria-expanded="false" aria-controls="{{ $cardId }}" aria-label="Xem {{ $spot['product']->name }}">
                                    <span aria-hidden="true"></span>
                                </button>

                                <div class="hotspot-card {{ $spot['x'] > 55 ? 'hotspot-card--left' : '' }}" id="{{ $cardId }}" style="--x: {{ $spot['x'] }}%; --y: {{ $spot['y'] }}%" hidden>
                                    <img src="{{ $spot['product']->thumbnail_url }}" alt="" width="96" height="128" loading="lazy">
                                    <div class="hotspot-card__body">
                                        <p class="hotspot-card__name">{{ $spot['product']->name }}</p>
                                        <x-price :price="$spot['product']->price" :sale-price="$spot['product']->sale_price" />
                                        @if ($spot['product']->isInStock())
                                            <div class="hotspot-card__sizes" aria-label="Chọn size để thêm vào giỏ">
                                                @foreach ($spot['product']->quickAddVariants() as $variant)
                                                    <button type="button" class="product-card__size" data-add-to-cart data-variant-id="{{ $variant->id }}" @disabled($variant->stock < 1) aria-label="Thêm size {{ $variant->size }} vào giỏ">{{ $variant->size }}</button>
                                                @endforeach
                                            </div>
                                        @else
                                            <p class="stock-note stock-note--low">Tạm hết hàng</p>
                                        @endif
                                        <a href="{{ route('products.show', $spot['product']) }}" class="link-underline">Xem chi tiết</a>
                                    </div>
                                    <button type="button" class="hotspot-card__close" data-hotspot-close aria-label="Đóng"><i class="bi bi-x-lg" aria-hidden="true"></i></button>
                                </div>
                            @endforeach
                        </div>

                        <figcaption class="look__caption">
                            <span class="look__index">Look {{ str_pad((string) ($lookIndex + 1), 2, '0', STR_PAD_LEFT) }}</span>
                            <strong>{{ $look['title'] }}</strong>
                            <span>{{ $look['caption'] }}</span>
                        </figcaption>
                    </figure>
                @endforeach
            </div>
        </div>
    </section>

    {{-- 5. FLASH SALE: đồng hồ đếm ngược tới cuối ngày, số "lật" khi đổi --}}
    @if ($flashSaleProducts->isNotEmpty())
        <section class="section section--tint flash-sale" aria-labelledby="flashSaleTitle">
            <div class="container-bloom">
                <div class="flash-sale__head">
                    <div>
                        <p class="eyebrow">Ưu đãi chỉ trong hôm nay</p>
                        <h2 id="flashSaleTitle" class="flash-sale__title" data-split>Flash <em>sale</em></h2>
                    </div>

                    <div class="countdown" data-countdown="{{ $flashSaleSecondsLeft }}" role="timer" aria-label="Thời gian còn lại của flash sale">
                        @foreach ($countdownParts as $unit => $value)
                            <div class="countdown__unit">
                                <span class="countdown__digits" data-unit="{{ $unit }}">
                                    @foreach (str_split(str_pad((string) $value, 2, '0', STR_PAD_LEFT)) as $digit)
                                        <span class="flip-digit" data-value="{{ $digit }}"><span class="flip-digit__value">{{ $digit }}</span></span>
                                    @endforeach
                                </span>
                                <span class="countdown__label">{{ $countdownLabels[$unit] }}</span>
                            </div>
                            @unless ($loop->last)
                                <span class="countdown__sep" aria-hidden="true">:</span>
                            @endunless
                        @endforeach
                        <p class="countdown__ended">Flash sale hôm nay đã kết thúc, hẹn bạn ngày mai nhé!</p>
                    </div>

                    <a href="{{ route('products.index', ['sale' => 1]) }}" class="link-underline">Xem tất cả ưu đãi</a>
                </div>

                <div class="product-grid product-grid--4" data-reveal-stagger>
                    @foreach ($flashSaleProducts as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- 6. 03 — BÁN CHẠY NHẤT: tính từ số lượng đã bán trong các đơn hoàn thành --}}
    <section class="section container-bloom" aria-labelledby="bestSellersTitle">
        <div class="section-head">
            <span class="section-head__index">03</span>
            <h2 id="bestSellersTitle" class="section-head__title" data-split>Bán chạy <em>nhất</em></h2>
            <a href="{{ route('products.index', ['sort' => 'best_selling']) }}" class="link-underline">Xem tất cả</a>
        </div>

        <div class="product-grid product-grid--4" data-reveal-stagger>
            @foreach ($bestSellers as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </section>

    {{-- 7. #BLOOMIEGIRLS: lưới ảnh kiểu Instagram, rê chuột hiện lớp phủ hồng --}}
    <section class="section instagram" aria-labelledby="instagramTitle">
        <div class="container-bloom">
            <div class="instagram__head">
                <p class="eyebrow">Cộng đồng Bloomie</p>
                <h2 id="instagramTitle" class="section-head__title" data-split>#Bloomie<em>Girls</em></h2>
                <p>Gắn thẻ <strong>@bloomie.vn</strong> khi diện đồ Bloomie để xuất hiện tại đây.</p>
            </div>

            <div class="instagram__grid" data-reveal-stagger>
                @foreach ($instagramPosts as $post)
                    <a href="{{ config('shop.socials.instagram') }}" class="instagram__item" target="_blank" rel="noopener">
                        <img src="{{ brand_image($post['image'], $post['seed'], 600, 600) }}" alt="Khách hàng {{ $post['handle'] }} diện đồ Bloomie" width="600" height="600" loading="lazy">
                        <span class="instagram__overlay">
                            <i class="bi bi-instagram" aria-hidden="true"></i>
                            <span>{{ $post['handle'] }}</span>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endsection
