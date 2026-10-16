{{--
    Header · [TV2]
    - Trang có hero (body.has-hero): header trong suốt nằm đè lên ảnh, chữ trắng.
    - Cuộn trang: nền hồng nhạt mờ (backdrop-filter); cuộn xuống ẩn, cuộn lên hiện lại (motion.js).
    - $menuCategories, $cartCount do View Composer trong AppServiceProvider gửi sang.
--}}
<header class="site-header" data-site-header>
    <div class="site-header__inner container-bloom">
        <div class="site-header__left">
            <button class="icon-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#mobileMenu" aria-controls="mobileMenu" aria-label="Mở menu">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>

            <nav class="main-nav d-none d-lg-flex" aria-label="Menu chính">
                <div class="main-nav__item" data-mega>
                    <a href="{{ route('products.index') }}" class="main-nav__link" data-mega-trigger aria-haspopup="true" aria-expanded="false" aria-controls="megaMenu">
                        Sản phẩm <i class="bi bi-chevron-down" aria-hidden="true"></i>
                    </a>
                    @include('partials.mega-menu')
                </div>
                <a href="{{ route('products.index', ['sort' => 'newest']) }}" class="main-nav__link">Hàng mới</a>
                <a href="{{ route('products.index', ['sale' => 1]) }}" class="main-nav__link main-nav__link--sale">Sale</a>
                <a href="{{ route('pages.about') }}" class="main-nav__link {{ active_class('pages.about') }}">Về Bloomie</a>
            </nav>
        </div>

        <a href="{{ route('home') }}" class="site-logo" aria-label="Bloomie, về trang chủ">Bloomie</a>

        <div class="site-header__right">
            {{-- GĐ3 · TV2: search.js chặn click để mở overlay tìm kiếm. Khi chưa có JS, đây vẫn là link tới trang sản phẩm. --}}
            <a href="{{ route('products.index') }}" class="icon-btn" data-search-open aria-label="Tìm kiếm">
                <i class="bi bi-search" aria-hidden="true"></i>
            </a>
            <a href="{{ route('wishlist.index') }}" class="icon-btn d-none d-sm-inline-flex" aria-label="Sản phẩm yêu thích">
                <i class="bi bi-heart" aria-hidden="true"></i>
            </a>

            {{-- Màn hình rất nhỏ ẩn biểu tượng tài khoản (đã có trong menu mobile) để logo nằm đúng giữa --}}
            @auth
                <div class="dropdown d-none d-sm-block">
                    <button class="icon-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Tài khoản của {{ auth()->user()->name }}">
                        <i class="bi bi-person" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end bloom-dropdown">
                        <li class="bloom-dropdown__head">Xin chào, <strong>{{ auth()->user()->name }}</strong></li>
                        @if (auth()->user()->isAdmin())
                            <li><a class="dropdown-item" href="{{ route('admin.dashboard') }}"><i class="bi bi-speedometer2" aria-hidden="true"></i> Trang quản trị</a></li>
                        @endif
                        <li><a class="dropdown-item" href="{{ route('account.edit') }}"><i class="bi bi-person" aria-hidden="true"></i> Hồ sơ của tôi</a></li>
                        <li><a class="dropdown-item" href="{{ route('account.orders.index') }}"><i class="bi bi-bag-check" aria-hidden="true"></i> Đơn hàng của tôi</a></li>
                        <li><a class="dropdown-item" href="{{ route('wishlist.index') }}"><i class="bi bi-heart" aria-hidden="true"></i> Yêu thích</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right" aria-hidden="true"></i> Đăng xuất</button>
                            </form>
                        </li>
                    </ul>
                </div>
            @else
                <a href="{{ route('login') }}" class="icon-btn d-none d-sm-inline-flex" aria-label="Đăng nhập">
                    <i class="bi bi-person" aria-hidden="true"></i>
                </a>
            @endauth

            {{-- GĐ4 · TV3: cart.js chặn click để mở giỏ hàng dạng drawer, cập nhật số bằng Bloomie.setCartCount() --}}
            <a href="{{ route('cart.index') }}" class="icon-btn cart-btn" data-cart-open aria-label="Giỏ hàng">
                <i class="bi bi-bag" aria-hidden="true"></i>
                <span class="cart-count" data-cart-count="{{ $cartCount }}">{{ $cartCount }}</span>
            </a>
        </div>
    </div>
</header>
