{{--
    Thanh thông báo trên cùng: chữ chạy vô tận bằng CSS (mục 08 trong app.css), không cần JS. · [TV2]
    Hai nhóm chữ giống hệt nhau chạy nối đuôi nên vòng lặp liền mạch. Trình đọc màn hình chỉ đọc
    câu ẩn bên dưới một lần, phần chữ chạy được đánh dấu aria-hidden.
--}}
<div class="announcement-bar" role="region" aria-label="Ưu đãi của Bloomie">
    <p class="visually-hidden">{{ implode('. ', config('shop.announcements')) }}.</p>
    <div class="marquee" style="--marquee-duration: 32s" aria-hidden="true">
        @for ($group = 0; $group < 2; $group++)
            <div class="marquee__group">
                @for ($repeat = 0; $repeat < 3; $repeat++)
                    @foreach (config('shop.announcements') as $announcement)
                        <span>{{ $announcement }}</span>
                        <span class="marquee__star">✦</span>
                    @endforeach
                @endfor
            </div>
        @endfor
    </div>
</div>
