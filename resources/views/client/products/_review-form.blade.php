{{--
    Khung viết / sửa đánh giá cuối trang chi tiết sản phẩm · [TV3]
    Biến $userReview, $reviewPermission do View Composer trong AppServiceProvider gửi sang (xem chú thích ở đó).
      - Khách vãng lai: link đăng nhập, đăng nhập xong quay lại đúng khung này.
      - Đã viết đánh giá: form sửa (PUT /danh-gia/{id}).
      - Được viết (có đơn hoàn thành chứa sản phẩm): form viết mới (POST /san-pham/{slug}/danh-gia).
      - Chưa được viết: câu giải thích lấy từ ReviewPolicy::create.
--}}
<div class="review-form-box" id="review-form">
    @guest
        <p class="review-form-box__note">
            <i class="bi bi-chat-heart" aria-hidden="true"></i>
            Bạn đã mua sản phẩm này?
            <a href="{{ route('login', ['redirect' => route('products.show', $product, false).'#review-form']) }}" class="link-underline">Đăng nhập để viết đánh giá</a>
        </p>
    @else
        @if ($userReview || $reviewPermission?->allowed())
            <h3 class="review-form-box__title">{{ $userReview ? 'Đánh giá của bạn' : 'Viết đánh giá' }}</h3>

            @if ($userReview && ! $userReview->is_visible)
                <x-alert type="info" class="review-form-box__alert">Đánh giá của bạn đang được Bloomie tạm ẩn để kiểm tra.</x-alert>
            @endif

            <form method="POST" action="{{ $userReview ? route('reviews.update', $userReview) : route('reviews.store', $product) }}" class="review-form" novalidate>
                @csrf
                @if ($userReview)
                    @method('PUT')
                @endif

                @php($currentRating = (int) old('rating', $userReview?->rating))

                {{-- 5 ô radio đặt theo thứ tự 5 → 1, CSS đảo lại (row-reverse) để rê chuột vào sao nào thì
                     các sao bên trái nó cùng sáng (dùng bộ chọn "~" của CSS, không cần JS) --}}
                <fieldset class="star-input">
                    <legend class="form-label">Chấm điểm <span class="field__required" aria-hidden="true">*</span></legend>
                    <div class="star-input__stars">
                        @for ($star = 5; $star >= 1; $star--)
                            <input type="radio" id="rating-{{ $star }}" name="rating" value="{{ $star }}" @checked($currentRating === $star)>
                            <label for="rating-{{ $star }}" title="{{ $star }} sao">
                                <i class="bi bi-star-fill" aria-hidden="true"></i>
                                <span class="visually-hidden">{{ $star }} sao</span>
                            </label>
                        @endfor
                    </div>
                    @error('rating')
                        <p class="field__error">{{ $message }}</p>
                    @enderror
                </fieldset>

                <x-input name="comment" type="textarea" label="Nhận xét" :value="$userReview?->comment" rows="4" maxlength="1000" placeholder="Chất liệu, form dáng, màu sắc có đúng như bạn mong đợi không?" />

                <button type="submit" class="btn-bloom">{{ $userReview ? 'Cập nhật đánh giá' : 'Gửi đánh giá' }}</button>
            </form>
        @else
            <p class="review-form-box__note">
                <i class="bi bi-info-circle" aria-hidden="true"></i>
                {{ $reviewPermission?->message() ?? 'Chỉ khách đã nhận hàng thành công mới đánh giá được sản phẩm này.' }}
            </p>
        @endif
    @endguest
</div>
