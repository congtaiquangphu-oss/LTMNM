<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Client\AccountController;
use App\Http\Controllers\Client\CartController;
use App\Http\Controllers\Client\CheckoutController;
use App\Http\Controllers\Client\ContactController;
use App\Http\Controllers\Client\HomeController;
use App\Http\Controllers\Client\OrderController;
use App\Http\Controllers\Client\PageController;
use App\Http\Controllers\Client\ProductController;
use App\Http\Controllers\Client\ReviewController;
use App\Http\Controllers\Client\SearchController;
use App\Http\Controllers\Client\WishlistController;
use App\Models\Review;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Routes của Bloomie · tích hợp: [TV1]
|--------------------------------------------------------------------------
| Quy ước: URL tiếng Việt không dấu (tốt cho SEO), tên route tiếng Anh, trong view luôn gọi
| route('ten.route') chứ không viết cứng URL.
|
| Từ GĐ2 đến GĐ5, route chưa có Controller được khai báo tạm bằng Route::view(...'coming-soon'...) để menu
| không lỗi. Tới GĐ6 mọi route đều trỏ tới Controller thật nên hai view trang tạm đã được xóa.
*/

// ---------------------------------------------------------------- Trang khách · GĐ3 · TV2
Route::get('/', [HomeController::class, 'index'])->name('home');

// {product:slug}: route model binding theo cột slug, URL dạng /san-pham/dam-lua-hai-day-dang-suong (tốt cho SEO)
Route::get('/san-pham', [ProductController::class, 'index'])->name('products.index');
Route::get('/san-pham/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/danh-muc/{category:slug}', [ProductController::class, 'category'])->name('categories.show');

Route::get('/gioi-thieu', [PageController::class, 'about'])->name('pages.about');
Route::get('/huong-dan-chon-size', [PageController::class, 'sizeGuide'])->name('pages.size-guide');

Route::get('/lien-he', [ContactController::class, 'create'])->name('contact.create');
// throttle:5,1 = mỗi IP gửi tối đa 5 lần/phút, quá thì nhận trang lỗi 429 (chống spam)
Route::post('/lien-he', [ContactController::class, 'store'])->middleware('throttle:5,1')->name('contact.store');

// ---------------------------------------------------------------- API nội bộ trả JSON (gọi bằng fetch)
// Nằm trong web.php để dùng chung session (giỏ hàng, đăng nhập) với trang web; tiền tố /api giúp
// bootstrap/app.php trả lỗi dạng JSON cho các đường dẫn này
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/san-pham/loc', [ProductController::class, 'filter'])->name('products.filter');
    Route::get('/san-pham/{product:slug}/xem-nhanh', [ProductController::class, 'quickView'])->name('products.quick-view');
    Route::get('/tim-kiem/goi-y', [SearchController::class, 'suggest'])->middleware('throttle:60,1')->name('search.suggest');

    // Giỏ hàng · GĐ4 · TV3. {variant} là id biến thể, nhận cả id của biến thể vừa bị xóa để bỏ khỏi giỏ.
    // block(): khóa session trong lúc xử lý. Khách bấm "thêm vào giỏ" 2 sản phẩm thật nhanh thì 2 request
    // chạy LẦN LƯỢT, request sau đọc giỏ đã có món trước; không có block() request sau ghi đè làm mất 1 món.
    Route::get('/gio-hang', [CartController::class, 'show'])->name('cart.show');
    Route::post('/gio-hang', [CartController::class, 'store'])->block()->name('cart.store');
    Route::patch('/gio-hang/{variant}', [CartController::class, 'update'])->whereNumber('variant')->block()->name('cart.update');
    Route::delete('/gio-hang/{variant}', [CartController::class, 'destroy'])->whereNumber('variant')->block()->name('cart.destroy');
    // throttle:10,1 chặn dò mã giảm giá bằng cách thử liên tục hàng nghìn mã
    Route::post('/ma-giam-gia', [CartController::class, 'applyCoupon'])->middleware('throttle:10,1')->block()->name('coupon.apply');
    Route::delete('/ma-giam-gia', [CartController::class, 'removeCoupon'])->block()->name('coupon.remove');

    Route::post('/yeu-thich/{product}', [WishlistController::class, 'toggle'])->middleware('auth')->name('wishlist.toggle');
});

Route::get('/gio-hang', [CartController::class, 'index'])->name('cart.index');

// ---------------------------------------------------------------- Xác thực
// guest: người ĐÃ đăng nhập mở các trang này sẽ bị đưa về trang chủ
Route::middleware('guest')->group(function () {
    Route::get('/dang-nhap', [LoginController::class, 'create'])->name('login');
    Route::post('/dang-nhap', [LoginController::class, 'store'])->name('login.store');
    Route::get('/dang-ky', [RegisterController::class, 'create'])->name('register');
    Route::post('/dang-ky', [RegisterController::class, 'store'])->name('register.store');
});

// Đăng xuất bằng POST (có CSRF) chứ không phải link GET, để trang web khác không thể
// lừa trình duyệt đăng xuất người dùng bằng một thẻ <img src="/dang-xuat">
Route::post('/dang-xuat', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

// ---------------------------------------------------------------- Tài khoản (cần đăng nhập)
Route::middleware('auth')->group(function () {
    Route::get('/tai-khoan', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/tai-khoan', [AccountController::class, 'update'])->name('account.update');
    Route::put('/tai-khoan/mat-khau', [AccountController::class, 'updatePassword'])->name('account.password');

    // ------------------------------------------------------------ Mua hàng · GĐ4 · TV3
    // Chưa đăng nhập mà vào /thanh-toan thì về /dang-nhap, đăng nhập xong tự quay lại đây (redirect()->intended)
    Route::get('/thanh-toan', [CheckoutController::class, 'index'])->name('checkout.index');
    // block(): bấm "Đặt hàng" 2 lần (hoặc 2 tab cùng lúc) thì lần sau chờ lần trước xong, đọc giỏ đã trống
    // và báo lỗi, không tạo 2 đơn trùng nhau
    Route::post('/thanh-toan', [CheckoutController::class, 'store'])->block()->name('checkout.store');

    // {order:code}: tìm đơn theo mã (BL261015K7Q2M) thay vì id 1, 2, 3 để người khác không đoán được số đơn.
    // can('view', 'order'): OrderPolicy kiểm tra đúng chủ đơn, đổi mã trên URL thành đơn người khác thì nhận 403
    Route::get('/dat-hang-thanh-cong/{order:code}', [CheckoutController::class, 'success'])
        ->can('view', 'order')
        ->name('checkout.success');

    Route::get('/tai-khoan/don-hang', [OrderController::class, 'index'])->name('account.orders.index');
    Route::get('/tai-khoan/don-hang/{order:code}', [OrderController::class, 'show'])
        ->can('view', 'order')
        ->name('account.orders.show');
    Route::post('/tai-khoan/don-hang/{order:code}/huy', [OrderController::class, 'cancel'])
        ->can('cancel', 'order')
        ->block()
        ->name('account.orders.cancel');

    Route::get('/yeu-thich', [WishlistController::class, 'index'])->name('wishlist.index');

    // [Review::class, 'product']: gọi ReviewPolicy::create($user, $product) với $product lấy từ URL
    Route::post('/san-pham/{product:slug}/danh-gia', [ReviewController::class, 'store'])
        ->can('create', [Review::class, 'product'])
        ->name('reviews.store');
    Route::put('/danh-gia/{review}', [ReviewController::class, 'update'])
        ->can('update', 'review')
        ->name('reviews.update');
});

// ---------------------------------------------------------------- Quản trị · GĐ5 · TV4
// auth: chưa đăng nhập thì về /dang-nhap; admin (EnsureUserIsAdmin): khách hàng vào thì nhận trang 403.
// Route::resource() sinh sẵn đủ 7 route CRUD theo quy ước Laravel (index, create, store, edit, update, destroy...);
// except/only bỏ các route không dùng. Các route riêng (toggle, in hóa đơn...) khai báo trước resource tương ứng.
Route::prefix('admin')
    ->name('admin.')
    ->middleware(['auth', 'admin'])
    ->group(function () {
        Route::get('/', [Admin\DashboardController::class, 'index'])->name('dashboard');

        Route::resource('categories', Admin\CategoryController::class)->except('show');

        Route::patch('products/{product}/toggle', [Admin\ProductController::class, 'toggle'])->name('products.toggle');
        Route::delete('products/images/{image}', [Admin\ProductController::class, 'destroyImage'])->name('products.images.destroy');
        Route::resource('products', Admin\ProductController::class)->except('show');

        Route::get('orders/{order}/in', [Admin\OrderController::class, 'print'])->name('orders.print');
        Route::patch('orders/{order}/status', [Admin\OrderController::class, 'updateStatus'])->name('orders.status');
        Route::patch('orders/{order}/paid', [Admin\OrderController::class, 'markPaid'])->name('orders.paid');
        Route::resource('orders', Admin\OrderController::class)->only(['index', 'show']);

        Route::patch('users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');
        Route::resource('users', Admin\UserController::class)->only(['index', 'show']);

        Route::resource('coupons', Admin\CouponController::class)->except('show');

        Route::patch('reviews/{review}/toggle', [Admin\ReviewController::class, 'toggle'])->name('reviews.toggle');
        Route::resource('reviews', Admin\ReviewController::class)->only(['index', 'destroy']);

        Route::patch('contacts/{contact}/read', [Admin\ContactController::class, 'markRead'])->name('contacts.read');
        Route::resource('contacts', Admin\ContactController::class)->only(['index', 'show', 'destroy']);
    });

// ---------------------------------------------------------------- Chỉ có khi APP_ENV=local
// Không tồn tại trên môi trường thật, dùng để cả nhóm xem và chụp ảnh giao diện cho báo cáo
if (app()->isLocal()) {
    Route::view('/design-system', 'client.design-system')->name('design-system');

    Route::get('/xem-trang-loi/{code}', fn (string $code) => abort((int) $code))
        ->whereIn('code', ['403', '404', '419', '429', '500'])
        ->name('error-preview');
}
