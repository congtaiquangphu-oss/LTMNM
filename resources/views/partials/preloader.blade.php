{{--
    Preloader: chữ BLOOMIE trượt lên từng ký tự rồi màn hồng kéo lên. · [TV2]
    Toàn bộ chuyển động viết bằng CSS (mục 11 trong app.css) nên vẫn chạy dù GSAP chưa tải xong.
    Chỉ hiện khi <html> có class "is-preloading" (do partials/motion-boot thêm ở lần vào đầu tiên).
--}}
<div class="preloader" aria-hidden="true">
    <div class="preloader__logo">
        @foreach (mb_str_split('BLOOMIE') as $index => $letter)
            <span style="--i: {{ $index }}">{{ $letter }}</span>
        @endforeach
    </div>
    <p class="preloader__tagline">{{ config('shop.slogan') }}</p>
</div>
