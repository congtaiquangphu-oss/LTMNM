{{--
    Nội dung giỏ hàng, dùng chung cho 3 nơi · [TV3]
      $view = 'drawer'    giỏ trượt từ phải: sửa số lượng, xóa, tổng tiền, nút thanh toán
      $view = 'page'      trang /gio-hang: thêm ô mã giảm giá
      $view = 'checkout'  cột tóm tắt ở trang thanh toán: không sửa số lượng, có ô mã giảm giá và nút "Đặt hàng"
    $cart lấy từ CartService::summary(). Các API của CartController render lại đúng file này để cart.js thay HTML,
    nên định dạng tiền, ảnh, nút bấm chỉ viết một lần ở đây.
--}}
@php
    $isEditable = $view !== 'checkout';
    $addedVariantId ??= null;
@endphp

<div class="cart cart--{{ $view }}">
    @foreach ($cart['notices'] as $notice)
        <x-alert type="warning" class="cart__notice">{{ $notice }}</x-alert>
    @endforeach

    @if ($cart['lines']->isEmpty())
        <x-empty-state icon="bi-bag-heart" title="Giỏ hàng đang trống" :action-url="route('products.index')" action-label="Khám phá sản phẩm" class="cart__empty">
            Những món đồ xinh xắn đang chờ bạn đó. Thêm vài món vào giỏ nhé!
        </x-empty-state>
    @else
        <div class="cart__main">
            @if ($view !== 'checkout')
                <div class="free-ship {{ $cart['free_shipping_remaining'] === 0 ? 'is-unlocked' : '' }}">
                    <p class="free-ship__text">
                        @if ($cart['free_shipping_remaining'] > 0)
                            <i class="bi bi-truck" aria-hidden="true"></i>
                            Mua thêm <strong>{{ format_vnd($cart['free_shipping_remaining']) }}</strong> để được miễn phí giao hàng
                        @else
                            <i class="bi bi-gift" aria-hidden="true"></i>
                            Đơn của bạn được <strong>miễn phí giao hàng</strong>
                        @endif
                    </p>
                    {{-- Thanh tiến trình co giãn bằng transform: scaleX (không đổi width) để chuyển động mượt --}}
                    <span class="free-ship__bar" aria-hidden="true">
                        <span class="free-ship__fill" style="--progress: {{ round($cart['free_shipping_progress'], 3) }}" data-free-ship-progress></span>
                    </span>
                </div>
            @endif

            <ul class="cart-lines" aria-label="Sản phẩm trong giỏ">
                @foreach ($cart['lines'] as $line)
                    @php
                        $variant = $line['variant'];
                        $product = $line['product'];
                        $productUrl = route('products.show', $product);
                    @endphp

                    <li class="cart-line {{ $variant->id === $addedVariantId ? 'is-new' : '' }}" data-cart-line="{{ $variant->id }}">
                        <a href="{{ $productUrl }}" class="cart-line__media" tabindex="-1" aria-hidden="true">
                            <img src="{{ $product->thumbnail_url }}" alt="" width="96" height="128" loading="lazy">
                        </a>

                        <div class="cart-line__body">
                            <div class="cart-line__top">
                                <h3 class="cart-line__name"><a href="{{ $productUrl }}">{{ $product->name }}</a></h3>
                                @if ($isEditable)
                                    <button type="button" class="cart-line__remove" data-cart-remove aria-label="Xóa {{ $product->name }}, {{ $variant->label }} khỏi giỏ">
                                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                                    </button>
                                @endif
                            </div>

                            <p class="cart-line__variant">
                                <span class="color-dot" style="--dot: {{ $variant->color_hex }}" aria-hidden="true"></span>
                                {{ $variant->color }} · Size {{ $variant->size }}
                            </p>
                            <x-price :price="$product->price" :sale-price="$product->sale_price" class="cart-line__unit" />

                            <div class="cart-line__bottom">
                                @if ($isEditable)
                                    <div class="qty-stepper qty-stepper--sm">
                                        <button type="button" data-cart-step="-1" aria-label="Giảm số lượng {{ $product->name }}" @disabled($line['quantity'] <= 1)>
                                            <i class="bi bi-dash" aria-hidden="true"></i>
                                        </button>
                                        <input type="number" value="{{ $line['quantity'] }}" min="1" max="{{ $line['max_quantity'] }}" inputmode="numeric" aria-label="Số lượng {{ $product->name }}" data-cart-qty>
                                        <button type="button" data-cart-step="1" aria-label="Tăng số lượng {{ $product->name }}" @disabled($line['quantity'] >= $line['max_quantity'])>
                                            <i class="bi bi-plus" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                @else
                                    <span class="cart-line__qty">Số lượng: {{ $line['quantity'] }}</span>
                                @endif

                                <strong class="cart-line__total">{{ format_vnd($line['line_total']) }}</strong>
                            </div>

                            @if ($variant->isRunningLow())
                                <p class="stock-note stock-note--low cart-line__stock">Chỉ còn {{ $variant->stock }} sản phẩm</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        <div class="cart__aside">
            <div class="cart-summary">
                @if ($view !== 'drawer')
                    <h2 class="cart-summary__title">{{ $view === 'checkout' ? 'Đơn hàng của bạn' : 'Tóm tắt đơn hàng' }}</h2>

                    <div class="coupon-box">
                        @if ($cart['coupon'])
                            <div class="coupon-applied">
                                <i class="bi bi-ticket-perforated" aria-hidden="true"></i>
                                <p class="coupon-applied__text">
                                    <strong>{{ $cart['coupon']->code }}</strong>
                                    <span>{{ $cart['coupon_label'] }}</span>
                                </p>
                                <button type="button" class="coupon-applied__remove" data-coupon-remove>Bỏ mã</button>
                            </div>
                        @else
                            {{-- Form riêng, KHÔNG lồng trong form thanh toán (HTML không cho form lồng nhau); cart.js gửi bằng fetch --}}
                            <form class="coupon-form" data-coupon-form novalidate>
                                <label for="couponCode-{{ $view }}" class="form-label">Mã giảm giá</label>
                                <div class="coupon-form__row">
                                    <input type="text" id="couponCode-{{ $view }}" name="coupon_code" class="form-control" placeholder="VD: BLOOMIE10" maxlength="30" autocomplete="off" autocapitalize="characters" spellcheck="false" aria-describedby="couponError-{{ $view }}">
                                    <button type="submit" class="btn-bloom btn-bloom--outline btn-bloom--sm">Áp dụng</button>
                                </div>
                                <p class="field__error" id="couponError-{{ $view }}" data-coupon-error hidden></p>
                            </form>
                        @endif
                    </div>
                @endif

                <dl class="cart-summary__rows">
                    <div class="cart-summary__row">
                        <dt>Tạm tính <span>({{ $cart['count'] }} sản phẩm)</span></dt>
                        <dd>{{ format_vnd($cart['subtotal']) }}</dd>
                    </div>
                    @if ($cart['coupon'])
                        <div class="cart-summary__row cart-summary__row--discount">
                            <dt>Giảm giá <span class="coupon-tag">{{ $cart['coupon']->code }}</span></dt>
                            <dd>−{{ format_vnd($cart['discount']) }}</dd>
                        </div>
                    @endif
                    <div class="cart-summary__row">
                        <dt>Phí giao hàng</dt>
                        <dd>{{ $cart['shipping_fee'] > 0 ? format_vnd($cart['shipping_fee']) : 'Miễn phí' }}</dd>
                    </div>
                    <div class="cart-summary__row cart-summary__row--total">
                        <dt>Tổng cộng</dt>
                        <dd>{{ format_vnd($cart['total']) }}</dd>
                    </div>
                </dl>

                @if ($view === 'checkout')
                    {{-- form="checkoutForm": nút nằm ngoài thẻ <form> nhưng vẫn gửi form thanh toán --}}
                    <button type="submit" form="checkoutForm" class="btn-bloom btn-bloom--block cart-summary__cta">Đặt hàng</button>
                    <p class="cart-summary__note">
                        <i class="bi bi-shield-check" aria-hidden="true"></i>
                        Đổi trả trong 7 ngày nếu sản phẩm lỗi hoặc không vừa size.
                    </p>
                @else
                    <a href="{{ route('checkout.index') }}" class="btn-bloom btn-bloom--block cart-summary__cta">Thanh toán</a>
                    @guest
                        <p class="cart-summary__note">Bạn sẽ đăng nhập ở bước thanh toán, giỏ hàng vẫn được giữ nguyên.</p>
                    @endguest
                    <a href="{{ $view === 'drawer' ? route('cart.index') : route('products.index') }}" class="link-underline cart-summary__link">
                        {{ $view === 'drawer' ? 'Xem giỏ hàng' : 'Tiếp tục mua sắm' }}
                    </a>
                @endif
            </div>
        </div>
    @endif
</div>
