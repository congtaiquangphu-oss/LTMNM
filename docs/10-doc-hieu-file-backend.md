# Đọc hiểu mã nguồn Bloomie · Phần 3: Từng file phía server

> Các file xếp theo **đường đi của một yêu cầu**: route › khởi động và middleware › Form Request › Controller ›
> Service › Model, Enum, Policy › Provider, helpers, config › database › lang › tests › file ở thư mục gốc.
> Ý nghĩa các trường (Vai trò, Hàm chính, Được gọi bởi, Gọi tới, Dữ liệu, Test, Luồng, TV) xem
> [phần 1, mục 6](08-doc-hieu-tong-quan.md). "Luồng N" là luồng thứ N trong [phần 2](09-doc-hieu-luong-hoat-dong.md).
>
> Quan hệ "được gọi bởi", "gọi tới" lấy bằng cách phân tích mã nguồn ngày 15/10/2026. Đường dẫn test viết gọn,
> bỏ phần `tests/Feature/Http/Controllers/` (VD `Client/CartControllerTest` là `tests/Feature/Http/Controllers/Client/CartControllerTest.php`).

| # | Nhóm | Thư mục |
|---|---|---|
| 1 | [Route](#be-routes) | `routes/` |
| 2 | [Khởi động ứng dụng](#be-bootstrap), [Middleware](#be-middleware) | `bootstrap/`, `app/Http/Middleware/` |
| 3 | [Form Request](#be-requests), [API Resource](#be-resources) | `app/Http/Requests/`, `app/Http/Resources/` |
| 4 | Controller: [xác thực](#be-controllers-auth), [khách hàng](#be-controllers-client), [quản trị](#be-controllers-admin) | `app/Http/Controllers/` |
| 5 | [Service](#be-services) | `app/Services/` |
| 6 | [Model](#be-models), [Enum](#be-enums), [Policy](#be-policies) | `app/Models/`, `app/Enums/`, `app/Policies/` |
| 7 | [Provider](#be-provider), [helpers](#be-helpers), [config](#be-config) | `app/Providers/`, `app/helpers.php`, `config/` |
| 8 | [database](#be-database): migration, factory, seeder | `database/` |
| 9 | [lang](#be-lang) | `lang/` |
| 10 | [tests](#be-tests) | `tests/` |
| 11 | [File ở thư mục gốc, storage](#be-root) | `/`, `storage/` |

---

<a id="be-routes"></a>
## 1. Route

| File | Vai trò | TV |
|---|---|---|
| [`routes/web.php`](#be-routes-web) | Toàn bộ URL của website, API nội bộ và trang quản trị | TV1 tích hợp; mỗi TV khai báo nhóm route của mình |
| `routes/console.php` | File mặc định của Laravel, khai báo lệnh mẫu `php artisan inspire`; dự án không dùng | Mặc định |

<a id="be-routes-web"></a>
### `routes/web.php`

- **Vai trò:** bảng chỉ đường duy nhất: mỗi dòng nối một URL và phương thức HTTP với một hàm của Controller, kèm middleware. Bảng đầy đủ các route xem ở [`docs/00`](00-giai-doan-0-khoi-dong.md) mục 7, đối chiếu với code bằng `php artisan route:list --except-vendor`.
- **Hàm chính:** các nhóm route theo thứ tự trong file:
  - Trang khách: `home`, `products.index`, `products.show` (`{product:slug}` tìm theo slug), `categories.show`, `pages.about`, `pages.size-guide`, `contact.create`, `contact.store` (`throttle:5,1`).
  - Nhóm `prefix('api')->name('api.')`: lọc sản phẩm, xem nhanh, gợi ý tìm kiếm (`throttle:60,1`), giỏ hàng, mã giảm giá (`throttle:10,1`), yêu thích (`auth`). Nằm trong `web.php` chứ không trong `api.php` để dùng chung session (giỏ hàng, đăng nhập) với trang web.
  - `->block()` trên các route ghi giỏ hàng, đặt hàng, hủy đơn: khóa session trong lúc xử lý, 2 request cùng lúc chạy lần lượt.
  - Nhóm `guest`: đăng nhập, đăng ký. `logout` là `POST` có middleware `auth`.
  - Nhóm `auth`: tài khoản, thanh toán, đơn của tôi, yêu thích, đánh giá. Route xem và hủy đơn dùng `{order:code}` (tìm theo mã đơn) và `->can('view', 'order')`, `->can('cancel', 'order')` (gọi `OrderPolicy`); đánh giá dùng `->can('create', [Review::class, 'product'])` (gọi `ReviewPolicy`).
  - Nhóm `prefix('admin')->name('admin.')->middleware(['auth', 'admin'])`: `Route::resource()` cho danh mục, sản phẩm, đơn hàng, khách hàng, mã giảm giá, đánh giá, liên hệ; các route riêng (`toggle`, `status`, `paid`, `in`, `read`, `images.destroy`) khai báo trước `resource` tương ứng. Phía quản trị tìm đơn theo **id**.
  - Chỉ khi `app()->isLocal()`: `/design-system` và `/xem-trang-loi/{code}`.
- **Được gọi bởi:** `bootstrap/app.php` (`withRouting(web: ...)`). Mọi view và JS dùng tên route qua `route('...')`; JS nhận địa chỉ API qua khối `#bloomie-routes` của `layouts/app`.
- **Gọi tới:** 21 controller trong `app/Http/Controllers` (tại thời điểm viết), `Review::class` cho policy, view `client.design-system`.
- **Test:** gián tiếp qua mọi test controller; `Admin/DashboardControllerTest::test_customer_gets_403_on_admin_pages` kiểm tra nhóm `admin`.
- **Luồng:** tất cả.
- **TV:** TV1 dựng khung và tích hợp; TV2 nhóm trang khách và API lọc, tìm kiếm; TV3 nhóm giỏ hàng, mua hàng, đơn của tôi; TV4 nhóm `/admin`.

---

<a id="be-bootstrap"></a>
## 2. Khởi động ứng dụng và middleware

| File | Vai trò | TV |
|---|---|---|
| [`bootstrap/app.php`](#be-bootstrap-app) | Tạo ứng dụng: file route, middleware, cách trả lỗi | TV1 |
| `bootstrap/providers.php` | Danh sách service provider tự viết, chỉ có `AppServiceProvider` | Mặc định |
| `bootstrap/cache/.gitignore` | Giữ thư mục chứa file cache do `php artisan optimize` sinh ra, không đưa file cache lên Git | Mặc định |
| [`EnsureUserIsActive`](#be-middleware) | Đăng xuất tài khoản bị khóa | TV1 |
| [`EnsureUserIsAdmin`](#be-middleware) | Chặn người không phải quản trị viên | TV1 |

<a id="be-bootstrap-app"></a>
### `bootstrap/app.php`

- **Vai trò:** từ Laravel 11 không còn `app/Http/Kernel.php`: route, middleware, xử lý lỗi đều khai báo tại đây. `public/index.php` nạp file này cho mọi yêu cầu.
- **Hàm chính:**
  - `withRouting()`: file `routes/web.php`, `routes/console.php` và đường kiểm tra sống `/up`.
  - `withMiddleware()`: tên ngắn `admin` (`EnsureUserIsAdmin`), `active` (`EnsureUserIsActive`); gắn `EnsureUserIsActive` vào **cuối nhóm `web`** nên chạy ở mọi request; `redirectGuestsTo()` đưa khách chưa đăng nhập về `login`; `redirectUsersTo()` đưa người đã đăng nhập mở trang của nhóm `guest` về `home`.
  - `withExceptions()`: `shouldRenderJsonWhen()` trả lỗi JSON khi đường dẫn là `api/*` hoặc request mong JSON (`Accept: application/json`), còn lại là trang lỗi trong `resources/views/errors`.
- **Được gọi bởi:** `public/index.php`, `artisan`.
- **Gọi tới:** `EnsureUserIsAdmin`, `EnsureUserIsActive`, route `login`, `home`.
- **Test:** `ErrorPagesTest::test_api_error_is_returned_as_json_for_fetch_requests`, `Middleware/EnsureUserIsActiveTest`, `Client/CheckoutControllerTest::test_guest_is_redirected_to_login`, `Auth/RegisterControllerTest::test_logged_in_customer_is_sent_home_from_register_page`.
- **Luồng:** 0, [12](09-doc-hieu-luong-hoat-dong.md#luong-12), [18](09-doc-hieu-luong-hoat-dong.md#luong-18), [19](09-doc-hieu-luong-hoat-dong.md#luong-19).
- **TV:** TV1.

<a id="be-middleware"></a>
### `app/Http/Middleware/`

#### `EnsureUserIsActive.php`

- **Vai trò:** đăng xuất ngay tài khoản bị quản trị viên khóa, ở request kế tiếp, kể cả khi đăng nhập bằng "Ghi nhớ đăng nhập".
- **Hàm chính:** `handle()`: chưa đăng nhập hoặc `is_active = true` thì cho đi tiếp; ngược lại `Auth::logout()`, xóa session, tạo CSRF token mới; request `fetch` nhận JSON 401, trang thường chuyển về `login` kèm flash `error`.
- **Được gọi bởi:** `bootstrap/app.php` (cuối nhóm `web` và alias `active`).
- **Gọi tới:** câu `auth.inactive` trong `lang/vi/auth.php`.
- **Test:** `Middleware/EnsureUserIsActiveTest` (trang thường và API).
- **Luồng:** [18](09-doc-hieu-luong-hoat-dong.md#luong-18).
- **TV:** TV1.

#### `EnsureUserIsAdmin.php`

- **Vai trò:** cửa chặn khu vực `/admin`. Luôn đặt sau `auth`: `auth` lo "đã đăng nhập chưa", middleware này lo "có quyền quản trị không".
- **Hàm chính:** `handle()`: `$request->user()?->isAdmin()` sai thì `abort(403, 'Khu vực này chỉ dành cho quản trị viên.')`.
- **Được gọi bởi:** `bootstrap/app.php` (alias `admin`), nhóm route `/admin` trong `routes/web.php`.
- **Gọi tới:** `User::isAdmin()`.
- **Test:** `Admin/DashboardControllerTest::test_customer_gets_403_on_admin_pages` (nhóm `de-bai`), `ErrorPagesTest::test_customer_opening_admin_sees_reason_on_403_page`.
- **Luồng:** [14](09-doc-hieu-luong-hoat-dong.md#luong-14), [19](09-doc-hieu-luong-hoat-dong.md#luong-19).
- **TV:** TV1.

---

<a id="be-requests"></a>
## 3. Form Request và API Resource

Form Request là class kiểm tra dữ liệu gửi lên. Controller chỉ cần khai báo kiểu tham số, VD `store(CheckoutRequest $request)`, Laravel tự chạy theo thứ tự `prepareForValidation()` (chuẩn hóa) › `authorize()` › `rules()` › `after()` (kiểm tra chéo nhiều ô) **trước** khi vào hàm. Sai thì trang thường được đưa về form kèm lỗi và dữ liệu cũ, request `fetch` nhận JSON 422. Câu lỗi lấy từ `messages()` của class, không có thì từ `lang/vi/validation.php`.

Mọi `authorize()` trong dự án đều trả `true`: quyền đã được kiểm tra trước đó bằng middleware (`auth`, `admin`) hoặc policy ở route (`->can(...)`).

| File | Dùng ở | Điểm chính | TV |
|---|---|---|---|
| `Auth/LoginRequest` | `LoginController::store` | Email chữ thường; `authenticate()`: giới hạn 5 lần sai mỗi phút theo email + IP bằng `RateLimiter`, `Auth::attempt()`, chặn tài khoản bị khóa | TV1 |
| `Auth/RegisterRequest` | `RegisterController::store` | Chuẩn hóa họ tên, email, số điện thoại; email chưa có tài khoản; mật khẩu tối thiểu 8 ký tự, khớp ô nhập lại. Chỉ trường có trong `rules()` mới vào `validated()`, nên `role` gửi lén bị loại | TV1 |
| `Client/UpdateProfileRequest` | `AccountController::update` | Email không trùng tài khoản **khác** (`Rule::unique()->ignore()`) | TV1 |
| `Client/UpdatePasswordRequest` | `AccountController::updatePassword` | Rule `current_password`; mật khẩu mới khác mật khẩu cũ; túi lỗi riêng `$errorBag = 'updatePassword'` | TV1 |
| `Client/ProductFilterRequest` | `Client\ProductController` | **Làm sạch** tham số lọc thay vì báo lỗi (báo lỗi sẽ chuyển hướng về chính URL đó và lặp mãi); `validationData()` trả mảng đã làm sạch, `filters()` trả bộ lọc cho `ProductCatalogService::paginate()` | TV2 |
| `Client/ContactRequest` | `Client\ContactController::store` | Nội dung 10 tới 2000 ký tự; ô bẫy `website` có rule `prohibited`: robot điền vào là bị chặn | TV2 |
| `Client/AddToCartRequest` | `CartController::store` | Số lượng mặc định 1; biến thể phải tồn tại; số lượng tối đa `config('shop.max_quantity_per_item')`. Không có ô giá: giá luôn lấy từ CSDL | TV3 |
| `Client/UpdateCartItemRequest` | `CartController::update` | Số lượng 1 tới mức tối đa; muốn bỏ dòng thì gọi route xóa | TV3 |
| `Client/ApplyCouponRequest` | `CartController::applyCoupon` | Chỉ kiểm định dạng; mã còn dùng được hay không do `CouponService` quyết định | TV3 |
| `Client/CheckoutRequest` | `CheckoutController::store` | Người nhận, số điện thoại (bỏ khoảng trắng, dấu chấm; 10 số bắt đầu bằng 0), địa chỉ, ghi chú, `payment_method` thuộc enum `PaymentMethod`. Không nhận giá, tổng tiền | TV3 |
| `Client/CancelOrderRequest` | `Client\OrderController::cancel` | Lý do thuộc `REASONS` hoặc `other`; chọn `other` thì bắt buộc ghi rõ; `reasonText()` ghép câu lưu vào `orders.cancelled_reason` | TV3 |
| `Client/ReviewRequest` | `Client\ReviewController` | Số sao 1 tới 5, nhận xét tối đa 1000 ký tự; `getRedirectUrl()` lỗi thì quay về đúng khung đánh giá `#reviews` | TV3 |
| `Admin/ProductRequest` | `Admin\ProductController::store`, `update` | Xem khối riêng bên dưới | TV4 |
| `Admin/CategoryRequest` | `Admin\CategoryController` | Danh mục cha phải là danh mục gốc, không là cha của chính nó; `after()`: danh mục đang có con không được làm con; ảnh JPG, PNG, WEBP tối đa 2MB; `categoryData()` | TV4 |
| `Admin/CouponRequest` | `Admin\CouponController` | Mã viết hoa, không trùng; loại `CouponType`; `after()`: phần trăm không quá 100, số tiền tối thiểu 1.000₫; `max_uses` không nhỏ hơn số lượt đã dùng; `couponData()` đổi ngày thành đầu ngày, cuối ngày | TV4 |
| `Admin/UpdateOrderStatusRequest` | `Admin\OrderController::updateStatus` | `status` thuộc enum `OrderStatus`; hủy thì bắt buộc lý do; `nextStatus()`. Đúng luồng hay không do `OrderService::changeStatus()` kiểm tra | TV4 |

### `app/Http/Requests/Admin/ProductRequest.php`

- **Vai trò:** kiểm tra form thêm, sửa sản phẩm gồm cả nhiều dòng biến thể và nhiều ảnh; dùng chung cho `store` và `update`.
- **Hàm chính:**
  - `prepareForValidation()`: tự tạo slug, bỏ ký tự không phải số trong ô giá, checkbox không tick thành `false`, chuẩn hóa từng dòng biến thể (mã màu, SKU viết hoa) và đánh lại chỉ số 0, 1, 2 cho khớp thông báo lỗi.
  - `rules()`: tối đa `MAX_IMAGES` (8) ảnh, mỗi ảnh JPG, PNG, WEBP không quá 2MB; giá sale nhỏ hơn giá gốc; 1 tới 30 biến thể; size thuộc `ProductVariant::SIZES`; mã màu `#RRGGBB`; SKU không trùng trong form (`distinct`) và trong CSDL (hàm riêng `skuIsUnique()`, bỏ qua chính dòng đang sửa).
  - `after()`: 2 dòng trùng cả size lẫn màu (khớp ràng buộc `unique(product_id, size, color)` của bảng).
  - `productData()`, `variantRows()`, `newImages()`, `imageOrder()`: tách dữ liệu sạch cho `ProductAdminService`.
- **Được gọi bởi:** `Admin\ProductController::store`, `update`.
- **Gọi tới:** `ProductVariant` (hằng `SIZES`, truy vấn kiểm tra SKU).
- **Test:** `Admin/ProductControllerTest` (file không phải ảnh, ảnh quá 2MB, trùng size và màu, SKU trùng, giá sale không nhỏ hơn giá gốc).
- **Luồng:** [15](09-doc-hieu-luong-hoat-dong.md#luong-15).
- **TV:** TV4.

<a id="be-resources"></a>
### `app/Http/Resources/ProductSuggestionResource.php`

- **Vai trò:** định dạng JSON của một sản phẩm trong khung gợi ý tìm kiếm: chỉ đưa ra các trường JS cần, không trả nguyên model.
- **Hàm chính:** `toArray()`: tên, danh mục, link, ảnh, giá đã định dạng `350.000₫`, giá gốc nếu đang giảm.
- **Được gọi bởi:** `SearchController::suggest` qua `ProductSuggestionResource::collection()`.
- **Gọi tới:** `format_vnd()`, các accessor của `Product`.
- **Test:** `Client/SearchControllerTest::test_returns_matching_products_with_formatted_prices`.
- **Luồng:** [3](09-doc-hieu-luong-hoat-dong.md#luong-3).
- **TV:** TV2.

---

## 4. Controller

Controller trong dự án **mỏng**: nhận request (đã qua Form Request), gọi Service hoặc Model, trả view hoặc JSON. Mọi controller kế thừa `app/Http/Controllers/Controller.php`, file mặc định của Laravel và đang để trống. Mọi controller chỉ **được gọi bởi** `routes/web.php`, nên trường này không nhắc lại trong từng khối. `app/Http/Controllers/Admin/.gitkeep` là file rỗng giữ chỗ cho thư mục từ GĐ0, khi chưa có controller quản trị nào.

Service thường được nhận qua tham số hàm hoặc constructor, VD `index(DashboardService $dashboard)`: Laravel tự tạo đối tượng và truyền vào (dependency injection), controller không phải tự `new`.

<a id="be-controllers-auth"></a>
### 4.1 `app/Http/Controllers/Auth/`

| File | Route | TV |
|---|---|---|
| `LoginController` | `login`, `login.store`, `logout` | TV1, TV3 bổ sung `?redirect=` |
| `RegisterController` | `register`, `register.store` | TV1 |

Hồ sơ và đổi mật khẩu (`Client\AccountController`) cũng do TV1 làm, xem [khối riêng](#be-account-controller) ở mục 4.2.

#### `LoginController.php`

- **Vai trò:** hiện form đăng nhập, đăng nhập, đăng xuất.
- **Hàm chính:**
  - `create()`: `?redirect=` là đường dẫn nội bộ (bắt đầu bằng `/`, không phải `//`) thì ghi vào session `url.intended`; chặn lỗi open redirect. Trả view `auth.login`.
  - `store(LoginRequest)`: `authenticate()`, `session()->regenerate()` (chống session fixation), `redirect()->intended()` về trang định vào, mặc định quản trị viên vào `admin.dashboard`, khách về `home`.
  - `destroy()`: `Auth::logout()`, `invalidate()` session, `regenerateToken()`.
- **Gọi tới:** `LoginRequest::authenticate()`, `User::isAdmin()`, view `auth.login`.
- **Test:** `Auth/LoginControllerTest`.
- **Luồng:** [12](09-doc-hieu-luong-hoat-dong.md#luong-12), [9](09-doc-hieu-luong-hoat-dong.md#luong-9) (quay lại trang cũ sau khi bấm trái tim).
- **TV:** TV1; TV3 bổ sung phần `?redirect=` ở GĐ4.

#### `RegisterController.php`

- **Vai trò:** đăng ký tài khoản khách hàng rồi đăng nhập luôn.
- **Hàm chính:** `create()` trả `auth.register`; `store(RegisterRequest)`: `User::create($request->validated())`, `Auth::login()`, `session()->regenerate()`, về trang chủ kèm lời mời dùng mã BLOOMIE10.
- **Gọi tới:** `RegisterRequest`, `User`.
- **Dữ liệu:** `role`, `is_active` không nằm trong `$fillable` của `User` nên lấy giá trị mặc định của CSDL (`customer`, `true`); mật khẩu tự băm nhờ cast `hashed`.
- **Test:** `Auth/RegisterControllerTest`.
- **Luồng:** [12](09-doc-hieu-luong-hoat-dong.md#luong-12).
- **TV:** TV1.

<a id="be-controllers-client"></a>
### 4.2 `app/Http/Controllers/Client/`

| File | Việc | Service chính | TV |
|---|---|---|---|
| [`HomeController`](#be-home-controller) | Trang chủ | `ProductCatalogService` | TV2 |
| [`ProductController`](#be-client-product-controller) | Danh sách, danh mục, chi tiết, API lọc, xem nhanh | `ProductCatalogService` | TV2 |
| [`SearchController`](#be-search-controller) | API gợi ý tìm kiếm | `ProductCatalogService` | TV2 |
| [`PageController`](#be-page-controller) | Giới thiệu, hướng dẫn chọn size | `config/shop.php` | TV2 |
| [`ContactController`](#be-contact-controller) | Form liên hệ | Model `Contact` | TV2 |
| [`CartController`](#be-cart-controller) | Trang giỏ và API giỏ, mã giảm giá | `CartService` | TV3 |
| [`CheckoutController`](#be-checkout-controller) | Thanh toán, trang đặt hàng thành công | `CartService`, `OrderService`, `VietQrService` | TV3 |
| [`OrderController`](#be-client-order-controller) | Đơn của tôi, hủy đơn | `OrderService`, `VietQrService` | TV3 |
| [`WishlistController`](#be-wishlist-controller) | Yêu thích | Quan hệ `User::wishlistProducts()` | TV3 |
| [`ReviewController`](#be-client-review-controller) | Viết, sửa đánh giá | Quan hệ `User::reviews()` | TV3 |
| [`AccountController`](#be-account-controller) | Hồ sơ, đổi mật khẩu | Model `User` | TV1 |

<a id="be-home-controller"></a>
#### `HomeController.php`

- **Vai trò:** trang chủ: nội dung tĩnh lấy từ `config/home.php`, nội dung động lấy qua `ProductCatalogService`.
- **Hàm chính:** `index(ProductCatalogService)`: `featuredCategories(5)`, `newArrivals(10)`, `lookbook(config('home.lookbook'))`, `flashSale(4)`, `bestSellers(8)`, số giây còn lại tới 23:59:59 cho đồng hồ flash sale.
- **Gọi tới:** `ProductCatalogService`, `config('home.hero_slides')`, `config('home.instagram')`, view `client.home`.
- **Dữ liệu:** biến view `heroSlides`, `featuredCategories`, `newArrivals`, `looks`, `flashSaleProducts`, `flashSaleSecondsLeft`, `bestSellers`, `instagramPosts`.
- **Test:** `Client/HomeControllerTest`, `QueryCountTest`.
- **Luồng:** [1](09-doc-hieu-luong-hoat-dong.md#luong-1).
- **TV:** TV2.

<a id="be-client-product-controller"></a>
#### `ProductController.php` (phía khách)

- **Vai trò:** mọi trang và API hiển thị sản phẩm cho khách; truy vấn giao hết cho `ProductCatalogService`.
- **Hàm chính:**
  - `index(ProductFilterRequest)`: `/san-pham`; có `?category=` thì chuyển hẳn sang `/danh-muc/{slug}` (mỗi danh mục một địa chỉ, tốt cho SEO).
  - `category(ProductFilterRequest, Category)`: `/danh-muc/{category:slug}`, danh mục không tồn tại thì 404.
  - `filter(ProductFilterRequest)`: API cho `filters.js`, trả `{html, total, title}`; `html` render từ `client.products._results` nên giống hệt lúc tải trang.
  - `show(Product)`: sản phẩm bị ẩn thì 404; `load()` sẵn danh mục cha, ảnh, biến thể, 6 đánh giá đang hiện; lấy "đã xem gần đây" **trước** rồi mới ghi nhớ sản phẩm hiện tại.
  - `quickView(Product)`: API xem nhanh, trả `{html}` từ `client.products._quick-view`.
  - Hàm riêng `listing()` dựng trang danh sách dùng chung cho `index` và `category`; `findCategory()`, `listingTitle()`.
- **Gọi tới:** `ProductCatalogService` (`paginate`, `filterOptions`, `activeFilterChips`, `reviewSummary`, `related`, `recentlyViewed`, `rememberViewed`), view `client.products.index`, `show`, `_results`, `_quick-view`.
- **Test:** `Client/ProductControllerTest`, `QueryCountTest`.
- **Luồng:** [2](09-doc-hieu-luong-hoat-dong.md#luong-2), [4](09-doc-hieu-luong-hoat-dong.md#luong-4).
- **TV:** TV2.

<a id="be-search-controller"></a>
#### `SearchController.php`

- **Vai trò:** API gợi ý cho ô tìm kiếm toàn màn hình.
- **Hàm chính:** `suggest(Request, ProductCatalogService)`: cắt từ khóa còn tối đa 100 ký tự; dưới 2 ký tự trả rỗng, không truy vấn; ngược lại trả `{items, total, all_url}` với `items` qua `ProductSuggestionResource`.
- **Gọi tới:** `ProductCatalogService::suggest()`, `countMatching()`, `ProductSuggestionResource`.
- **Dữ liệu:** route có `throttle:60,1`.
- **Test:** `Client/SearchControllerTest`.
- **Luồng:** [3](09-doc-hieu-luong-hoat-dong.md#luong-3).
- **TV:** TV2.

<a id="be-page-controller"></a>
#### `PageController.php`

- **Vai trò:** 2 trang tĩnh; nội dung động nằm trong `config/shop.php`.
- **Hàm chính:** `about()` truyền `team` = `config('shop.team')`; `sizeGuide()` truyền `sizeChart` = `config('shop.size_chart')`.
- **Gọi tới:** view `client.pages.about`, `client.pages.size-guide`.
- **Test:** `Client/PageControllerTest`.
- **Luồng:** [11](09-doc-hieu-luong-hoat-dong.md#luong-11).
- **TV:** TV2.

<a id="be-contact-controller"></a>
#### `ContactController.php` (phía khách)

- **Vai trò:** trang liên hệ và lưu tin nhắn vào bảng `contacts`.
- **Hàm chính:** `create()` trả `client.contact` (view tự điền sẵn thông tin nếu khách đã đăng nhập); `store(ContactRequest)`: bỏ ô bẫy `website` rồi `Contact::create()`, quay lại kèm toast cảm ơn.
- **Gọi tới:** `ContactRequest`, `Contact`.
- **Dữ liệu:** route `store` có `throttle:5,1`.
- **Test:** `Client/ContactControllerTest`.
- **Luồng:** [11](09-doc-hieu-luong-hoat-dong.md#luong-11).
- **TV:** TV2.

<a id="be-cart-controller"></a>
#### `CartController.php`

- **Vai trò:** trang `/gio-hang` và toàn bộ API giỏ hàng cho `cart.js`. Mọi API trả cùng một dạng `{message, count, total, html}`, trong đó `html` là phần giỏ đã render sẵn cho đúng nơi đang hiển thị.
- **Hàm chính:**
  - `index()`: trang giỏ đầy đủ `client.cart.index`.
  - `show()`: `GET /api/gio-hang`, lấy giỏ cho drawer.
  - `store(AddToCartRequest)`: tìm biến thể kèm sản phẩm, `CartService::add()`.
  - `update(UpdateCartItemRequest, int $variant)`: biến thể vừa bị xóa thì bỏ khỏi giỏ thay vì báo 404; còn thì `CartService::update()`.
  - `destroy(int $variant)`, `applyCoupon(ApplyCouponRequest)`, `removeCoupon()`.
  - Hàm riêng `respond()`: đọc `?view=` (chỉ nhận `drawer`, `page`, `checkout` trong hằng `VIEWS`), gọi `CartService::summary()`, render `client.cart._content`.
- **Gọi tới:** `CartService`, `ProductVariant`, view `client.cart.index`, `client.cart._content`.
- **Dữ liệu:** route ghi giỏ có `->block()`; áp mã có `throttle:10,1`. Tham số `{variant}` là **số id**, không phải model, để xóa được cả biến thể không còn trong CSDL.
- **Test:** `Client/CartControllerTest`.
- **Luồng:** [5](09-doc-hieu-luong-hoat-dong.md#luong-5), [6](09-doc-hieu-luong-hoat-dong.md#luong-6).
- **TV:** TV3.

<a id="be-checkout-controller"></a>
#### `CheckoutController.php`

- **Vai trò:** trang thanh toán, đặt hàng, trang đặt hàng thành công. Cả 3 route cần đăng nhập.
- **Hàm chính:**
  - `index(Request, CartService)`: giỏ trống thì về `cart.index` kèm flash `info`; ngược lại truyền `cart`, `user` (điền sẵn form), `paymentMethods` = `PaymentMethod::cases()`.
  - `store(CheckoutRequest, OrderService)`: `OrderService::place($request->user(), $request->validated())`, chuyển tới `checkout.success`. Lỗi hết hàng, mã hết lượt là `ValidationException`, Laravel tự quay lại trang thanh toán kèm thông báo.
  - `success(Order, VietQrService)`: quyền xem do `OrderPolicy::view` kiểm ở route; truyền `qrUrl` (chỉ khi `isNeededFor()`), `bank`.
- **Gọi tới:** `CartService::summary()`, `OrderService::place()`, `VietQrService`, `PaymentMethod`, view `client.checkout.index`, `client.checkout.success`.
- **Test:** `Client/CheckoutControllerTest`.
- **Luồng:** [7](09-doc-hieu-luong-hoat-dong.md#luong-7).
- **TV:** TV3.

<a id="be-client-order-controller"></a>
#### `OrderController.php` (phía khách)

- **Vai trò:** "Đơn hàng của tôi": lịch sử, chi tiết có timeline, khách tự hủy đơn.
- **Hàm chính:**
  - `index()`: `OrderStatus::tryFrom(?status)` (giá trị lạ coi như xem tất cả); 8 đơn mỗi trang; số đơn từng trạng thái bằng một câu `GROUP BY`.
  - `show(Order, VietQrService)`: nạp dòng đơn kèm biến thể, sản phẩm (biến thể có thể đã bị xóa, khi đó hiện bằng dữ liệu chụp lại); đơn hoàn thành thì tìm sản phẩm khách đã đánh giá; truyền `cancelReasons` = `CancelOrderRequest::REASONS`.
  - `cancel(CancelOrderRequest, Order, OrderService)`: `OrderService::cancel($order, $request->reasonText(), byCustomer: true)`.
- **Gọi tới:** `OrderStatus`, `OrderService`, `VietQrService`, `CancelOrderRequest`, view `client.account.orders.index`, `client.account.orders.show`.
- **Dữ liệu:** route chi tiết, hủy dùng `{order:code}` và policy `view`, `cancel`; route hủy có `->block()`.
- **Test:** `Client/OrderControllerTest`, `Policies/OrderPolicyTest`.
- **Luồng:** [8](09-doc-hieu-luong-hoat-dong.md#luong-8).
- **TV:** TV3.

<a id="be-wishlist-controller"></a>
#### `WishlistController.php`

- **Vai trò:** danh sách yêu thích (bảng trung gian `wishlists`, quan hệ nhiều-nhiều `User` và `Product`).
- **Hàm chính:**
  - `index()`: sản phẩm đang bán trong danh sách, nạp sẵn `ProductCatalogService::CARD_RELATIONS`, sắp theo lúc thả tim mới nhất, 12 mỗi trang.
  - `toggle(Product)`: sản phẩm bị ẩn thì 404; `wishlistProducts()->toggle()` có thì xóa, chưa có thì thêm; trả `{active, message}`.
- **Gọi tới:** `User::wishlistProducts()`, `Product`, view `client.wishlist.index`.
- **Dữ liệu:** route `toggle` có `auth`: khách vãng lai nhận 401, `wishlist.js` đưa tới trang đăng nhập.
- **Test:** `Client/WishlistControllerTest`.
- **Luồng:** [9](09-doc-hieu-luong-hoat-dong.md#luong-9).
- **TV:** TV3.

<a id="be-client-review-controller"></a>
#### `ReviewController.php` (phía khách)

- **Vai trò:** viết và sửa đánh giá. Tới được đây là đã qua `ReviewPolicy` ở route.
- **Hàm chính:** `store(ReviewRequest, Product)`: `reviews()->createOrFirst()`, lỡ gửi 2 lần cùng lúc thì lần sau lấy lại đánh giá vừa tạo thay vì lỗi 500; `update(ReviewRequest, Review)`. Cả hai quay về `products.show` tại `#reviews`.
- **Gọi tới:** `ReviewRequest`, `User::reviews()`, `Review`.
- **Test:** `Client/ReviewControllerTest`, `Policies/ReviewPolicyTest`.
- **Luồng:** [10](09-doc-hieu-luong-hoat-dong.md#luong-10).
- **TV:** TV3.

<a id="be-account-controller"></a>
#### `AccountController.php`

- **Vai trò:** trang hồ sơ cá nhân và đổi mật khẩu (lịch sử đơn thuộc `Client\OrderController`).
- **Hàm chính:** `edit()` trả `client.account.edit`; `update(UpdateProfileRequest)`: `user()->update($request->validated())`; `updatePassword(UpdatePasswordRequest)`: gán mật khẩu mới, cast `hashed` tự băm.
- **Gọi tới:** `UpdateProfileRequest`, `UpdatePasswordRequest`, view `client.account.edit`.
- **Test:** `Client/AccountControllerTest`.
- **Luồng:** [13](09-doc-hieu-luong-hoat-dong.md#luong-13).
- **TV:** TV1.

<a id="be-controllers-admin"></a>
### 4.3 `app/Http/Controllers/Admin/`

Mọi route quản trị nằm trong nhóm `['auth', 'admin']`, tên bắt đầu bằng `admin.`, model trên URL tìm theo **id**. Các trang danh sách cùng một cách lọc: `Validator::make($request->query(), ...)->valid()` chỉ giữ tham số hợp lệ, giá trị lạ trên URL bị bỏ qua thay vì báo lỗi; từ khóa tìm kiếm được thoát ký tự `%`, `_` của LIKE; `paginate(15)->withQueryString()`.

| File | Route | Service, Request | TV |
|---|---|---|---|
| [`DashboardController`](#be-admin-dashboard-controller) | `admin.dashboard` | `DashboardService` | TV4 |
| [`ProductController`](#be-admin-product-controller) | `resource` trừ `show` + `toggle`, `images.destroy` | `ProductAdminService`, `ProductRequest` | TV4 |
| [`OrderController`](#be-admin-order-controller) | `index`, `show` + `status`, `paid`, `print` | `OrderService`, `UpdateOrderStatusRequest` | TV4 |
| [`UserController`](#be-admin-user-controller) | `index`, `show` + `toggle` | Model `User` | TV4 |
| [`CategoryController`, `CouponController`, `ReviewController`, `ContactController`](#be-admin-crud) | Mẫu CRUD chung | `CategoryRequest`, `CouponRequest`, `ImageUploadService` | TV4 |

<a id="be-admin-dashboard-controller"></a>
#### `DashboardController.php`

- **Vai trò:** trang Tổng quan; mọi số liệu do `DashboardService` tính, controller chỉ gom lại.
- **Hàm chính:** `index(DashboardService)`: `summaryCards()`, `revenueByMonth(6)`, `revenueByCategory()`, `topProducts(5)`, `topCustomers(5)`, `latestOrders(5)`.
- **Gọi tới:** `DashboardService`, view `admin.dashboard`.
- **Dữ liệu:** biến view `cards`, `revenueByMonth`, `revenueByCategory`, `topProducts`, `topCustomers`, `latestOrders`.
- **Test:** `Admin/DashboardControllerTest`, `Services/DashboardServiceTest`.
- **Luồng:** [14](09-doc-hieu-luong-hoat-dong.md#luong-14).
- **TV:** TV4.

<a id="be-admin-product-controller"></a>
#### `ProductController.php` (quản trị)

- **Vai trò:** quản lý sản phẩm: danh sách có tìm, lọc; thêm, sửa kèm ảnh và biến thể; bật tắt nhanh; xóa. Phần ghi nhiều bảng và file ảnh nằm trong `ProductAdminService`.
- **Hàm chính:**
  - `index()`: tìm theo tên hoặc SKU, lọc danh mục (`inCategory`), trạng thái, sắp hết hàng; `withSum('variants as total_stock')` và `withCount` số biến thể sắp hết bằng truy vấn con.
  - `create()`, `edit(Product)`: form dùng chung; `edit` nạp ảnh và biến thể sắp theo size, màu.
  - `store(ProductRequest)`, `update(ProductRequest, Product)`: gọi `ProductAdminService::create()`, `update()`, xong chuyển tới trang sửa.
  - `destroy(Product)`, `destroyImage(ProductImage)`.
  - `toggle(Request, Product)`: `field` phải là khóa của hằng `TOGGLE_FIELDS` (`is_active`, `is_featured`), gọi `ProductAdminService::toggle()`.
- **Gọi tới:** `ProductAdminService`, `ProductRequest`, `Category::roots()`, view `admin.products.index`, `create`, `edit`.
- **Test:** `Admin/ProductControllerTest`.
- **Luồng:** [15](09-doc-hieu-luong-hoat-dong.md#luong-15).
- **TV:** TV4.

<a id="be-admin-order-controller"></a>
#### `OrderController.php` (quản trị)

- **Vai trò:** quản lý đơn: lọc, xem, chuyển trạng thái đúng luồng, xác nhận thanh toán, in hóa đơn.
- **Hàm chính:**
  - `index()`: lọc theo trạng thái (`Rule::enum(OrderStatus::class)`), phương thức thanh toán, mã đơn, khoảng ngày (so sánh khoảng để MySQL dùng được index); số đơn từng tab bằng một câu `GROUP BY`.
  - `show(Order)`: nạp dòng đơn, biến thể, sản phẩm, khách, mã giảm giá.
  - `updateStatus(UpdateOrderStatusRequest, Order)`: `OrderService::changeStatus($order, $request->nextStatus(), lý do)`.
  - `markPaid(Order)`: `OrderService::markPaid()`.
  - `print(Order)`: trang `admin.orders.print` không dùng layout quản trị.
- **Gọi tới:** `OrderService`, `UpdateOrderStatusRequest`, `OrderStatus`, `PaymentMethod`, view `admin.orders.index`, `show`, `print`.
- **Test:** `Admin/OrderControllerTest`.
- **Luồng:** [17](09-doc-hieu-luong-hoat-dong.md#luong-17).
- **TV:** TV4.

<a id="be-admin-user-controller"></a>
#### `UserController.php`

- **Vai trò:** quản lý khách hàng: danh sách, lịch sử mua, khóa và mở khóa.
- **Hàm chính:**
  - `index()`: chỉ khách hàng (`User::customers()`), số đơn (`withCount`), tổng chi tiêu đơn hoàn thành (`withSum`); tìm theo họ tên, email, số điện thoại; lọc đang hoạt động, đã khóa.
  - `show(User)`: đơn của khách 10 mỗi trang, số đơn theo trạng thái, tổng chi tiêu (`orders()->completed()->sum('total')`).
  - `toggle(User)`: từ chối khóa tài khoản quản trị viên; đảo `is_active` bằng gán trực tiếp.
- **Gọi tới:** `User`, `OrderStatus`, view `admin.users.index`, `admin.users.show`.
- **Test:** `Admin/UserControllerTest`, `Middleware/EnsureUserIsActiveTest`.
- **Luồng:** [18](09-doc-hieu-luong-hoat-dong.md#luong-18).
- **TV:** TV4.

<a id="be-admin-crud"></a>
#### Mẫu CRUD chung: `CategoryController`, `CouponController`, `ReviewController`, `ContactController`

Cả 4 file đi theo cùng một mẫu, mô tả ở [Luồng 16](09-doc-hieu-luong-hoat-dong.md#luong-16): `index()` lọc và phân trang; `create()`, `edit()` dùng chung một `_form`; `store()`, `update()` nhận Form Request rồi `Model::create()`, `update()`; `destroy()` xóa rồi quay lại kèm flash `success` hoặc `error`.

| File | Hàm public | Gọi tới | View | Điểm riêng | Test |
|---|---|---|---|---|---|
| `CategoryController` | `index`, `create`, `store`, `edit`, `update`, `destroy` | `CategoryRequest::categoryData()`, `ImageUploadService::store()`, `delete()` | `admin.categories.index`, `create`, `edit` | Danh sách nạp sẵn số sản phẩm và số danh mục con; thay hoặc gỡ ảnh thì xóa file cũ; chặn xóa khi còn danh mục con hoặc còn sản phẩm | `Admin/CategoryControllerTest` |
| `CouponController` | `index`, `create`, `store`, `edit`, `update`, `destroy` | `CouponRequest::couponData()` | `admin.coupons.index`, `create`, `edit` | Danh sách đếm số đơn đã dùng mỗi mã; xóa mã thì khóa ngoại `coupon_id` của đơn cũ thành NULL, số tiền giảm vẫn giữ | `Admin/CouponControllerTest` |
| `ReviewController` | `index`, `toggle`, `destroy` | Model `Review` | `admin.reviews.index` | Lọc theo hiện, ẩn, số sao, từ khóa (tên sản phẩm, tên khách, nội dung); `toggle()` đảo `is_visible` | `Admin/ReviewControllerTest` |
| `ContactController` | `index`, `show`, `markRead`, `destroy` | Model `Contact` | `admin.contacts.index`, `show` | Tin chưa đọc xếp đầu; `markRead()` đặt `is_read = true` | `Admin/ContactControllerTest` |

---

<a id="be-services"></a>
## 5. Service: `app/Services/`

Service chứa **nghiệp vụ**: quy tắc giỏ hàng, đặt hàng, thống kê... Tách khỏi controller để một quy tắc chỉ viết một lần, dùng ở nhiều nơi, và test riêng được. Laravel tự tạo service khi controller khai báo nó làm tham số.

| File | Việc | Dùng ở | TV |
|---|---|---|---|
| [`ProductCatalogService`](#be-product-catalog-service) | Truy vấn sản phẩm phía khách: lọc, sắp xếp, tìm, gợi ý, khối trang chủ | Home, Product, Search, Wishlist Controller | TV2 |
| [`CartService`](#be-cart-service) | Giỏ hàng trong session, mã đang áp, phí giao hàng | Cart, Checkout Controller, `OrderService`, `AppServiceProvider` | TV3 |
| [`CouponService`](#be-coupon-service) | Kiểm tra mã giảm giá, tính tiền giảm | `CartService`, `OrderService` | TV3 |
| [`OrderService`](#be-order-service) | Đặt hàng, hủy đơn, đổi trạng thái, xác nhận thanh toán | Checkout, Order Controller (khách và quản trị) | TV3, TV4 bổ sung |
| [`VietQrService`](#be-vietqr-service) | Link ảnh QR chuyển khoản | Checkout, Order Controller phía khách | TV3 |
| [`DashboardService`](#be-dashboard-service) | Số liệu trang Tổng quan | `Admin\DashboardController` | TV4 |
| [`ProductAdminService`](#be-product-admin-service) | Ghi sản phẩm, biến thể, ảnh | `Admin\ProductController` | TV4 |
| [`ImageUploadService`](#be-image-upload-service) | Lưu, xóa file ảnh tải lên | `ProductAdminService`, `Admin\CategoryController` | TV4 |

<a id="be-product-catalog-service"></a>
### `ProductCatalogService.php`

- **Vai trò:** mọi truy vấn sản phẩm cho phía khách. Cùng một logic lọc dùng ở trang tất cả sản phẩm, trang danh mục và API lọc AJAX; để trong controller thì phải chép 3 lần.
- **Hàm chính:**
  - Hằng `CARD_RELATIONS` (`images`, `variants`: nạp sẵn để vẽ thẻ sản phẩm không bị N+1), `SORTS` (`newest`, `best_selling`, `price_asc`, `price_desc`), `PRICE_RANGES` (khóa như `300-500` chính là giá trị `?price=` trên URL).
  - `paginate($filters, ?Category)`: chỉ sản phẩm `active()`; danh mục gồm cả danh mục con; tìm theo tên; lọc giá theo **giá khách thực trả** (`Product::FINAL_PRICE_SQL`); size và màu phải thuộc **cùng một** biến thể còn hàng; chỉ hàng đang giảm; sắp xếp; `config('shop.per_page')` sản phẩm mỗi trang.
  - `filterOptions()`: danh mục, các màu đang có hàng (`GROUP BY` màu), size, khoảng giá cho cột lọc. `activeFilterChips()`: các chip bộ lọc đang áp, mỗi chip kèm URL đã bỏ đúng điều kiện đó.
  - Khối trang chủ: `featuredCategories()` (đếm cả sản phẩm của danh mục con), `newArrivals()`, `bestSellers()` (scope `withSoldQuantity`, chỉ đơn hoàn thành), `flashSale()` (giảm sâu nhất trước), `lookbook()` (đổi slug trong `config/home.php` thành model, bỏ chấm trỏ tới sản phẩm đã ẩn).
  - Trang chi tiết: `related()` (cùng danh mục con, thiếu thì lấy thêm trong danh mục cha), `rememberViewed()`, `recentlyViewed()` (session `recently_viewed`, tối đa 8, đúng thứ tự xem), `reviewSummary()` (điểm trung bình và phân bố số sao bằng `GROUP BY rating`, chỉ đánh giá đang hiện).
  - Tìm kiếm: `suggest()` (tên **bắt đầu** bằng từ khóa xếp trước), `countMatching()`. Hàm riêng `nameContains()`, `keywordVariants()` (thêm các cách viết đổi `d` thành `đ`, tối đa 8 cách), `escapeLike()`, `applySort()`.
- **Được gọi bởi:** `HomeController`, `Client\ProductController`, `SearchController`, `WishlistController` (hằng `CARD_RELATIONS`), `ProductFilterRequest` (hằng `SORTS`, `PRICE_RANGES`).
- **Gọi tới:** `Product` (scope `active`, `inCategory`, `withSoldQuantity`, quan hệ `visibleReviews`), `Category::roots()`, `ProductVariant`, `config('shop.per_page')`.
- **Dữ liệu:** session `recently_viewed`.
- **Test:** `Services/ProductCatalogServiceTest`, `Client/ProductControllerTest`, `Client/HomeControllerTest`, `Client/SearchControllerTest`, `QueryCountTest`.
- **Luồng:** [1](09-doc-hieu-luong-hoat-dong.md#luong-1), [2](09-doc-hieu-luong-hoat-dong.md#luong-2), [3](09-doc-hieu-luong-hoat-dong.md#luong-3), [4](09-doc-hieu-luong-hoat-dong.md#luong-4).
- **TV:** TV2.

<a id="be-cart-service"></a>
### `CartService.php`

- **Vai trò:** giỏ hàng lưu trong session. Session **chỉ** lưu `[id biến thể => số lượng]` (khóa `cart`) và mã giảm giá đang áp (khóa `cart_coupon`); giá, tên, ảnh luôn đọc lại từ CSDL vì giá có thể đã đổi và không bao giờ tin dữ liệu phía khách. Dùng session nên khách chưa đăng nhập vẫn mua được; đăng nhập chỉ đổi mã session, giỏ giữ nguyên.
- **Hàm chính:**
  - `items()`, `count()` (chỉ đọc session, không truy vấn, nên View Composer gọi ở mọi trang vẫn nhẹ), `couponCode()`.
  - `add()`, `update()`, `remove(int $variantId)`, `clear()`. Thêm và sửa đều qua hàm riêng `ensureCanBuy()`: sản phẩm còn bán, còn hàng, không vượt tồn kho và giới hạn mỗi món. Đây là kiểm tra "mềm" để báo sớm; kiểm tra quyết định nằm ở `OrderService::place()`.
  - `applyCoupon()` (lưu **mã**, không lưu số tiền giảm), `removeCoupon()`.
  - `shippingFeeFor()`: tính trên tiền **sau giảm**; từ `shop.free_ship_threshold` miễn phí, dưới thì `shop.shipping_fee`. `maxQuantityFor()`: nhỏ hơn giữa tồn kho và `shop.max_quantity_per_item`.
  - `summary()`: đọc lại biến thể kèm sản phẩm (2 truy vấn cho cả giỏ), đồng thời **dọn giỏ**: bỏ món ngừng bán, hết hàng, giảm số lượng vượt tồn kho, bỏ mã không còn hợp lệ (hàm riêng `resolveCoupon()`); mỗi thay đổi có một câu trong `notices`. Trả `lines`, `count`, `subtotal`, `coupon`, `coupon_label`, `discount`, `shipping_fee`, `total`, `free_shipping_remaining`, `free_shipping_progress`, `notices`.
- **Được gọi bởi:** `CartController`, `CheckoutController`, `OrderService`, View Composer `layouts.app` trong `AppServiceProvider`.
- **Gọi tới:** `CouponService` (`findUsable`, `problemWith`, `discountFor`, `describe`), `ProductVariant`, `Coupon`, `config('shop.*')`.
- **Dữ liệu:** session `cart`, `cart_coupon`.
- **Test:** `Client/CartControllerTest`, `Client/CheckoutControllerTest`.
- **Luồng:** [5](09-doc-hieu-luong-hoat-dong.md#luong-5), [6](09-doc-hieu-luong-hoat-dong.md#luong-6), [7](09-doc-hieu-luong-hoat-dong.md#luong-7).
- **TV:** TV3.

<a id="be-coupon-service"></a>
### `CouponService.php`

- **Vai trò:** một bộ quy tắc mã giảm giá dùng ở 2 thời điểm: lúc khách bấm "Áp dụng" (báo lỗi ngay) và lúc bấm "Đặt hàng" (kiểm tra lại trong transaction, vì mã có thể vừa hết lượt).
- **Hàm chính:**
  - `normalizeCode()`: bỏ khoảng trắng, viết hoa.
  - `problemWith()`: lý do mã **không** dùng được, theo thứ tự: không tồn tại › đã tắt › chưa tới ngày bắt đầu › đã hết hạn › hết lượt › chưa đủ giá trị tối thiểu (kèm số tiền cần mua thêm). Trả `null` nếu dùng được.
  - `findUsable()` (tìm theo mã khách nhập rồi kiểm tra), `ensureUsable()` (kiểm tra một mã đã có, sai thì ném `ValidationException` vào trường `coupon_code`).
  - `discountFor()`: gọi `Coupon::calculateDiscount()`. `describe()`: câu mô tả như "Giảm 10%, tối đa 100.000₫, đơn từ 300.000₫".
- **Được gọi bởi:** `CartService`, `OrderService` (`ensureUsable`, `discountFor`).
- **Gọi tới:** `Coupon` (`hasUsesLeft()`, `calculateDiscount()`), `CouponType`, `format_vnd()`.
- **Test:** `Services/CouponServiceTest`, `Client/CartControllerTest`.
- **Luồng:** [6](09-doc-hieu-luong-hoat-dong.md#luong-6), [7](09-doc-hieu-luong-hoat-dong.md#luong-7).
- **TV:** TV3.

<a id="be-order-service"></a>
### `OrderService.php`

- **Vai trò:** mọi thao tác đổi **nhiều bảng cùng lúc** của đơn hàng (`orders`, `order_items`, tồn kho `product_variants.stock`, `coupons.used_count`). Mỗi thao tác chạy trong `DB::transaction()`: hoặc lưu hết, hoặc không lưu gì.
- **Hàm chính:**
  - `place(User, $shipping)`: giỏ trống thì báo lỗi; trong `DB::transaction(..., attempts: 3)`: khóa các dòng biến thể bằng `lockForUpdate()` theo thứ tự id (tránh deadlock); hàm riêng `buildLines()` gom **mọi** lỗi tồn kho một lượt và chụp lại tên, size, màu, ảnh, giá; hàm riêng `lockCoupon()` khóa dòng mã rồi `CouponService::ensureUsable()`; tạo đơn với `Order::generateCode()` và tiền do server tự tính; `createMany()` dòng đơn; trừ tồn kho; tăng lượt dùng mã. Xong transaction thì `CartService::clear()`.
  - `cancel(Order, $reason, $byCustomer)`: khóa dòng đơn; khách chỉ hủy được đơn "Chờ xác nhận" (`isCancellableByCustomer()`), quản trị viên theo `canTransitionTo(Cancelled)`; cộng lại tồn kho (bỏ qua biến thể đã bị xóa), trả 1 lượt mã.
  - `changeStatus(Order, OrderStatus $next, ?$reason)`: hủy thì đi qua `cancel()`; trạng thái khác thì khóa đơn, kiểm `canTransitionTo()`, chuyển sang Hoàn thành thì `is_paid = true`.
  - `markPaid(Order)`: từ chối đơn đã hủy hoặc đã thanh toán.
- **Được gọi bởi:** `CheckoutController::store` (`place`), `Client\OrderController::cancel` (`cancel`), `Admin\OrderController` (`changeStatus`, `markPaid`).
- **Gọi tới:** `CartService` (`items`, `couponCode`, `shippingFeeFor`, `clear`), `CouponService`, `ProductVariant`, `Order`, `Coupon`, `OrderStatus`, `config('shop.hotline')`.
- **Test:** `Client/CheckoutControllerTest`, `Client/OrderControllerTest`, `Admin/OrderControllerTest`. Khóa dòng `lockForUpdate()` không kiểm được trên SQLite của PHPUnit; phép thử 2 tiến trình trên MySQL ghi ở [`docs/04`](04-giai-doan-4-mua-hang.md) mục 8.
- **Luồng:** [7](09-doc-hieu-luong-hoat-dong.md#luong-7), [8](09-doc-hieu-luong-hoat-dong.md#luong-8), [17](09-doc-hieu-luong-hoat-dong.md#luong-17).
- **TV:** TV3 (`place`, `cancel`); TV4 bổ sung `changeStatus`, `markPaid` ở GĐ5.

<a id="be-vietqr-service"></a>
### `VietQrService.php`

- **Vai trò:** tạo link ảnh QR chuyển khoản chuẩn VietQR từ `img.vietqr.io`: không cần cài thư viện sinh QR, app ngân hàng nào cũng quét được.
- **Hàm chính:** `imageUrl(Order)` ghép ngân hàng, số tài khoản, mẫu `compact2`, số tiền, nội dung, tên tài khoản; `isNeededFor(Order)`: đơn chuyển khoản, chưa thanh toán, chưa hủy hay hoàn thành; `transferContent()`: nội dung chuyển khoản chính là mã đơn; `bankInfo()`.
- **Được gọi bởi:** `CheckoutController::success`, `Client\OrderController::show`.
- **Gọi tới:** `config('shop.bank.*')` (giá trị lấy từ `.env`: `SHOP_BANK_ID`, `SHOP_BANK_ACCOUNT`, `SHOP_BANK_NAME`), `PaymentMethod`, `OrderStatus`.
- **Test:** `Client/CheckoutControllerTest::test_success_page_shows_vietqr_for_unpaid_bank_transfer`, `test_success_page_hides_vietqr_for_cash_on_delivery`.
- **Luồng:** [7](09-doc-hieu-luong-hoat-dong.md#luong-7), [8](09-doc-hieu-luong-hoat-dong.md#luong-8).
- **TV:** TV3.

<a id="be-dashboard-service"></a>
### `DashboardService.php`

- **Vai trò:** số liệu trang Tổng quan. Doanh thu **chỉ** tính đơn hoàn thành. Truy vấn thống kê viết bằng Query Builder (`JOIN`, `GROUP BY`), câu SQL thuần tương đương ghi ngay trên mỗi hàm để giải thích khi vấn đáp.
- **Hàm chính:**
  - `summaryCards()`: doanh thu tháng này so với **cùng kỳ** tháng trước (từ ngày 1 tới cùng ngày, cùng giờ), số đơn chờ xác nhận, số khách, số biến thể sắp hết của sản phẩm đang bán.
  - `revenueByMonth($months)`: tháng không có đơn vẫn có giá trị 0. `revenueByCategory()`: gộp danh mục con về danh mục gốc bằng `LEFT JOIN categories AS parents` và `COALESCE`.
  - `topProducts()`, `topCustomers()`, `latestOrders()`.
  - Hàm riêng `completedRevenueBetween()`, `monthExpression()` (MySQL `DATE_FORMAT`, SQLite `strftime`).
- **Được gọi bởi:** `Admin\DashboardController`.
- **Gọi tới:** `Order`, `User::customers()`, `ProductVariant::lowStock()`, `OrderStatus`, facade `DB`.
- **Test:** `Services/DashboardServiceTest`, `Admin/DashboardControllerTest`.
- **Luồng:** [14](09-doc-hieu-luong-hoat-dong.md#luong-14).
- **TV:** TV4.

<a id="be-product-admin-service"></a>
### `ProductAdminService.php`

- **Vai trò:** ghi một sản phẩm đụng tới 3 bảng (`products`, `product_images`, `product_variants`) và ổ đĩa (file ảnh); gom ở đây để chạy trong một transaction và dọn file khi có lỗi.
- **Hàm chính:**
  - `create()`, `update()`: lưu file ảnh **trước** transaction (transaction chỉ hoàn tác được CSDL); trong transaction lưu sản phẩm, hàm riêng `syncVariants()` (xóa dòng đã bỏ trước, sửa dòng có id, thêm dòng mới, `generateSku()` dạng `BL007-M-HONGPHAN` nếu để trống), `syncImages()` (xếp ảnh cũ theo thứ tự mới, nối ảnh mới, `refreshThumbnail()`). Có lỗi thì xóa file vừa lưu rồi ném lỗi tiếp.
  - `delete()`: xóa sản phẩm (khóa ngoại tự xóa ảnh, biến thể, đánh giá, yêu thích; dòng đơn cũ chỉ mất liên kết) rồi mới xóa file.
  - `deleteImage()`: xóa ảnh trong transaction, ảnh kế tiếp lên làm ảnh đại diện, rồi xóa file.
  - `toggle($product, $field)`: đảo một cột true/false, trả giá trị mới.
- **Được gọi bởi:** `Admin\ProductController`.
- **Gọi tới:** `ImageUploadService`, `Product`, `ProductImage`, `ProductVariant`.
- **Test:** `Admin/ProductControllerTest`.
- **Luồng:** [15](09-doc-hieu-luong-hoat-dong.md#luong-15).
- **TV:** TV4.

<a id="be-image-upload-service"></a>
### `ImageUploadService.php`

- **Vai trò:** lưu và xóa ảnh quản trị viên tải lên. File nằm ở `storage/app/public/{thư mục}`, hiện ra web qua liên kết `public/storage` (lệnh `php artisan storage:link`).
- **Hàm chính:** `store($file, $directory)`: `$file->store()` trên disk `public`, tên ngẫu nhiên 40 ký tự, đuôi theo nội dung thật của file; `isUploaded($path)`: phân biệt file tải lên với link picsum (`https://...`) và ảnh mẫu (`images/...`); `delete($paths)`: chỉ xóa file tải lên.
- **Được gọi bởi:** `ProductAdminService`, `Admin\CategoryController`.
- **Gọi tới:** facade `Storage`.
- **Test:** `Services/ImageUploadServiceTest`, `Admin/ProductControllerTest`, `Admin/CategoryControllerTest`.
- **Luồng:** [15](09-doc-hieu-luong-hoat-dong.md#luong-15), [16](09-doc-hieu-luong-hoat-dong.md#luong-16).
- **TV:** TV4.

---

<a id="be-models"></a>
## 6. Model, Enum, Policy

### 6.1 Model: `app/Models/`

Mỗi model ứng với một bảng; cột và khóa ngoại xem [`docs/01`](01-giai-doan-1-csdl.md) mục 7, sơ đồ ERD ở [`docs/00`](00-giai-doan-0-khoi-dong.md) mục 5. Các quy ước chung:

- **`$fillable`** liệt kê cột được gán hàng loạt bằng `create()`, `update()`. Cột trạng thái và quyền (`users.role`, `users.is_active`, `orders.status`, `orders.is_paid`, `reviews.is_visible`, `contacts.is_read`, `coupons.used_count`) cố ý **không** có trong `$fillable`: chỉ code nghiệp vụ gán trực tiếp sau khi đã kiểm tra, form bị sửa cũng không đổi được (chặn mass assignment).
- **`casts()`** đổi kiểu khi đọc ra: tiền thành `integer`, cờ thành `boolean`, cột trạng thái thành enum, ngày thành đối tượng Carbon.
- **Scope** viết là `scopeActive()` nhưng gọi là `Product::active()`. **Accessor** viết là hàm `finalPrice()` trả `Attribute` nhưng gọi như thuộc tính `$product->final_price`.
- Hầu hết controller, service, factory, seeder, test đều dùng model, nên trường "Được gọi bởi" chỉ ghi nơi dùng hàm **riêng** của model.
- Thành viên: model, enum không có thẻ ở đầu file, do TV1 tạo ở GĐ1; các phần bổ sung sau có thẻ ngay tại chỗ (VD scope của TV2 trong `Product`).

| Model | Bảng | Quan hệ | Scope, hàm, accessor riêng | Test tiêu biểu |
|---|---|---|---|---|
| `User` | `users` | `orders()`, `reviews()`, `wishlistProducts()` (nhiều-nhiều qua `wishlists`) | `isAdmin()`, scope `customers()`; cast `password` = `hashed`, `role` = `UserRole` | `Auth/RegisterControllerTest`, `Admin/UserControllerTest` |
| `Category` | `categories` | `parent()`, `children()` (tự tham chiếu), `products()`, `childProducts()` (xuyên qua danh mục con, TV2 thêm ở GĐ3) | Trait `HasSlug`; scope `roots()`, `ordered()`; `isRoot()`, `selfAndChildrenIds()`; accessor `image_url` | `Admin/CategoryControllerTest`, `Client/ProductControllerTest` |
| `Product` | `products` | `category()`, `images()`, `variants()`, `reviews()`, `visibleReviews()`, `wishlistedBy()`, `orderItems()` (xuyên qua `product_variants`) | Xem khối riêng bên dưới | `Services/ProductCatalogServiceTest` |
| `ProductImage` | `product_images` | `product()` | Không có `created_at`, `updated_at`; accessor `url` | `Admin/ProductControllerTest` |
| `ProductVariant` | `product_variants` | `product()`, `orderItems()` | Hằng `SIZES`, `LOW_STOCK_THRESHOLD` (5); scope `inStock()`, `lowStock()`, `orderBySize()` (dùng `CASE` để chạy cả trên SQLite); `isRunningLow()`, `isOutOfStock()`; accessor `label` ("M / Hồng phấn") | `Admin/ProductControllerTest`, `Services/DashboardServiceTest` |
| `Coupon` | `coupons` | `orders()` | `calculateDiscount()` (chỉ tính, không kiểm tra; không bao giờ giảm quá tiền hàng), `hasUsesLeft()`; cast `type` = `CouponType` | `Services/CouponServiceTest` |
| `Order` | `orders` | `user()`, `items()`, `coupon()` | Scope `completed()` (nguồn duy nhất tính doanh thu); `generateCode()` sinh mã `BL` + `yymmdd` + 5 ký tự, bỏ O, 0, I, 1 cho khỏi đọc nhầm; `$attributes` mặc định `status = pending`; cast `status` = `OrderStatus`, `payment_method` = `PaymentMethod` | `Client/CheckoutControllerTest`, `Admin/OrderControllerTest` |
| `OrderItem` | `order_items` | `order()`, `variant()` (có thể `null` nếu biến thể đã bị xóa) | Lưu **bản chụp** tên, size, màu, ảnh, giá lúc đặt; accessor `line_total`, `thumbnail_url` | `Client/OrderControllerTest` |
| `Review` | `reviews` | `user()`, `product()` | Scope `visible()`; `is_visible` không có trong `$fillable` | `Client/ReviewControllerTest`, `Admin/ReviewControllerTest` |
| `Contact` | `contacts` | không có | Scope `unread()`; `is_read` không có trong `$fillable` | `Client/ContactControllerTest`, `Admin/ContactControllerTest` |

#### `Product.php`

- **Vai trò:** sản phẩm, model được dùng nhiều nhất phía khách.
- **Hàm chính:**
  - Hằng `NEW_ARRIVAL_DAYS` (30 ngày được gắn nhãn NEW), `FINAL_PRICE_SQL` (biểu thức SQL giá khách thực trả, để lọc và sắp xếp ngay trong CSDL).
  - Scope `active()`, `featured()`, `onSale()`, `inCategory()` (gồm danh mục con, dùng `Category::selfAndChildrenIds()`), `withSoldQuantity()` (thêm cột `sold_quantity` bằng truy vấn con, chỉ đơn hoàn thành).
  - `defaultColor()`, `quickAddVariants()` (mỗi size một biến thể của màu mặc định, cho nút size nhanh trên thẻ sản phẩm), `isInStock()`.
  - Accessor `final_price`, `is_on_sale`, `discount_percent`, `is_new`, `thumbnail_url` (qua helper `image_url()`).
- **Được gọi bởi:** `ProductCatalogService` (scope, quan hệ), `ProductAdminService`, `OrderService` (`final_price` khi chụp giá), `components/product-card` và các view sản phẩm (accessor), `ReviewPolicy`.
- **Gọi tới:** trait `HasSlug`, `Category`, `OrderItem`, `OrderStatus`.
- **Test:** `Services/ProductCatalogServiceTest`, `Client/ProductControllerTest`, `Client/HomeControllerTest`.
- **Luồng:** [1](09-doc-hieu-luong-hoat-dong.md#luong-1), [2](09-doc-hieu-luong-hoat-dong.md#luong-2), [4](09-doc-hieu-luong-hoat-dong.md#luong-4), [15](09-doc-hieu-luong-hoat-dong.md#luong-15).
- **TV:** TV1 tạo ở GĐ1; TV2 bổ sung `FINAL_PRICE_SQL`, `withSoldQuantity()`, `defaultColor()`, `quickAddVariants()`, `isInStock()` ở GĐ3.

#### `Concerns/HasSlug.php`

- **Vai trò:** trait tự sinh slug (đoạn URL) từ cột `name` khi lưu nếu slug đang trống, VD "Áo sơ mi lụa cổ nơ" thành `ao-so-mi-lua-co-no`; trùng thì thêm `-2`, `-3`.
- **Hàm chính:** `bootHasSlug()` (Laravel tự gọi theo quy ước `boot` + tên trait, đăng ký sự kiện `saving`), `generateUniqueSlug()`.
- **Được gọi bởi:** `Category`, `Product` (`use HasSlug`). Vì cần sự kiện model nên `DatabaseSeeder` không dùng trait `WithoutModelEvents`.
- **Test:** `Admin/CategoryControllerTest::test_creates_child_category_with_generated_slug_and_image`.
- **TV:** TV1.

<a id="be-enums"></a>
### 6.2 Enum: `app/Enums/`

Enum gom mọi quy tắc của một giá trị cố định về một chỗ: gõ sai tên case thì PHP báo lỗi ngay, nhãn tiếng Việt và màu badge nằm cùng nơi. Giá trị (`value`) của mỗi case chính là chuỗi lưu trong CSDL.

| File | Cột | Các case | Hàm | Dùng ở | TV |
|---|---|---|---|---|---|
| [`OrderStatus`](#be-order-status) | `orders.status` | `Pending`, `Confirmed`, `Shipping`, `Completed`, `Cancelled` | Xem khối riêng | `OrderService`, `OrderPolicy`, controller đơn hàng, `DashboardService`, view đơn hàng | TV1 |
| `PaymentMethod` | `orders.payment_method` | `Cod`, `BankTransfer` | `label()`, `shortLabel()` (bảng quản trị), `icon()`, `description()` (câu giải thích ở trang thanh toán) | `CheckoutRequest`, `CheckoutController`, `VietQrService`, `Admin\OrderController` | TV1; TV3 thêm `description()` |
| `CouponType` | `coupons.type` | `Percent`, `Fixed` | `label()` | `Coupon`, `CouponService`, `CouponRequest` | TV1 |
| `UserRole` | `users.role` | `Customer`, `Admin` | `label()` | `User::isAdmin()`, `UserFactory` | TV1 |
| `Concerns/HasOptions` | không có | không có | Trait buộc enum có `label()` và cấp sẵn `options()` trả `[value => nhãn]` cho thẻ `<select>`; tại thời điểm viết các view dùng thẳng `::cases()` nên `options()` chưa được gọi | 4 enum trên | TV1 |

<a id="be-order-status"></a>
#### `OrderStatus.php`

- **Vai trò:** trạng thái đơn và **luồng chuyển trạng thái** của cả hệ thống.
- **Hàm chính:** `label()`, `badgeClass()` (class màu trong CSS), `icon()` (Bootstrap Icons cho timeline); `nextStatuses()`: Chờ xác nhận › Đã xác nhận hoặc Đã hủy; Đã xác nhận › Đang giao hoặc Đã hủy; Đang giao › Hoàn thành; Hoàn thành, Đã hủy là trạng thái cuối. `canTransitionTo()` kiểm tra ở server; `isCancellableByCustomer()` (chỉ Chờ xác nhận); `flow()` 4 bước của timeline.
- **Được gọi bởi:** `OrderService` (`canTransitionTo`, `isCancellableByCustomer`, `label`), `OrderPolicy`, `UpdateOrderStatusRequest` (`from`), `Client\OrderController` (`tryFrom`), `admin/orders/show` (`nextStatuses` để chỉ hiện nút hợp lệ), `client/account/orders/_timeline` (`flow`), `components/status-badge` (`badgeClass`).
- **Test:** `Unit/Enums/OrderStatusTest`, `Admin/OrderControllerTest`.
- **Luồng:** [8](09-doc-hieu-luong-hoat-dong.md#luong-8), [17](09-doc-hieu-luong-hoat-dong.md#luong-17).
- **TV:** TV1.

<a id="be-policies"></a>
### 6.3 Policy: `app/Policies/`

Policy trả lời câu hỏi "**người này** có được làm việc này với **bản ghi này** không". Laravel tự tìm policy theo tên model (`Order` › `OrderPolicy`), không cần đăng ký. Gọi ở route bằng `->can(...)`, trong Blade bằng `@can`, trong code bằng `Gate::inspect()`. Khác middleware `admin` (chặn cả một khu vực theo vai trò), policy xét từng bản ghi.

#### `OrderPolicy.php`

- **Vai trò:** quyền của **khách** với đơn hàng. Quản trị viên xem đơn qua `/admin`, không đi qua policy này.
- **Hàm chính:** `view()`: đúng chủ đơn (`$order->user()->is($user)`, so khóa ngoại không cần truy vấn); `cancel()`: đúng chủ đơn và `isCancellableByCustomer()`.
- **Được gọi bởi:** route `checkout.success`, `account.orders.show` (`->can('view', 'order')`), `account.orders.cancel` (`->can('cancel', 'order')`); `@can('cancel', $order)` trong `client/account/orders/show`.
- **Test:** `Policies/OrderPolicyTest`, `Client/OrderControllerTest::test_customer_cannot_view_another_customers_order`.
- **Luồng:** [7](09-doc-hieu-luong-hoat-dong.md#luong-7), [8](09-doc-hieu-luong-hoat-dong.md#luong-8).
- **TV:** TV1.

#### `ReviewPolicy.php`

- **Vai trò:** quyền viết và sửa đánh giá. Trả `Response::deny('lý do')` thay cho `false` để trang 403 và form đánh giá hiện đúng lý do tiếng Việt.
- **Hàm chính:** `create(User, Product)`: chưa đánh giá sản phẩm này **và** có đơn hoàn thành chứa một biến thể của nó (truy vấn `EXISTS` lồng 2 tầng); `update(User, Review)`: đúng chủ đánh giá.
- **Được gọi bởi:** route `reviews.store` (`->can('create', [Review::class, 'product'])`), `reviews.update`; View Composer `client.products._review-form` trong `AppServiceProvider` (`Gate::forUser()->inspect()`).
- **Gọi tới:** `User::reviews()`, `User::orders()`, scope `Order::completed()`.
- **Test:** `Policies/ReviewPolicyTest`, `Client/ReviewControllerTest`.
- **Luồng:** [10](09-doc-hieu-luong-hoat-dong.md#luong-10).
- **TV:** TV3.

---

## 7. Provider, helpers, config

<a id="be-provider"></a>
### `app/Providers/AppServiceProvider.php`

- **Vai trò:** cài đặt chung chạy một lần mỗi request, trước khi vào controller.
- **Hàm chính:**
  - `register()`: để trống (mặc định).
  - `boot()`: `Model::preventLazyLoading()` và `preventSilentlyDiscardingAttributes()` khi không phải môi trường production (quên `with()` hoặc gán cột ngoài `$fillable` là báo lỗi ngay); `Paginator::useBootstrapFive()`; rồi hàm riêng `shareLayoutData()`.
  - `shareLayoutData()` đăng ký 3 **View Composer**, tức hàm tự chạy mỗi khi một view được render để cấp thêm biến:
    - `layouts.app`: `$menuCategories` (danh mục gốc kèm con, 2 truy vấn cố định), `$cartCount` (`CartService::count()`).
    - `client.products._review-form`: `$userReview`, `$reviewPermission` (`Gate::forUser($user)->inspect('create', [Review::class, $product])`).
    - `layouts.admin`: `$pendingOrdersCount`, `$unreadContactsCount`.
- **Được gọi bởi:** `bootstrap/providers.php`.
- **Gọi tới:** `Category::roots()`, `CartService::count()`, `Order`, `Contact::unread()`, `ReviewPolicy` qua `Gate`.
- **Test:** `QueryCountTest`, `SeedDataPagesTest` (dựa vào `preventLazyLoading` để bắt N+1).
- **Luồng:** 0, [1](09-doc-hieu-luong-hoat-dong.md#luong-1), [10](09-doc-hieu-luong-hoat-dong.md#luong-10), [14](09-doc-hieu-luong-hoat-dong.md#luong-14).
- **TV:** TV1 dựng khung và composer menu; TV3 thêm số trên giỏ và composer form đánh giá; TV4 thêm composer `layouts.admin`.

<a id="be-helpers"></a>
### `app/helpers.php`

- **Vai trò:** các hàm dùng chung gọi được ở mọi nơi (controller, service, Blade). Nạp tự động nhờ khai báo `autoload.files` trong `composer.json`; mỗi hàm bọc trong `function_exists()` để không lỗi khai báo trùng.
- **Hàm chính:**

  | Hàm | Làm gì | Dùng ở |
  |---|---|---|
  | `format_vnd($amount, $withSymbol = true)` | `350000` thành `350.000₫` | Hầu hết view có giá, `CouponService`, `ProductSuggestionResource` |
  | `discount_percent($price, $salePrice)` | Phần trăm giảm làm tròn, không âm, cho badge "-30%" | Accessor `discount_percent` của model `Product`, `components/price` |
  | `image_url($path)` | Đổi giá trị cột ảnh thành URL: giữ nguyên link `https://`, `images/...` thành `asset()`, file tải lên thành `asset('storage/...')`, trống thì ảnh `images/placeholder.svg` | Accessor ảnh của `Product`, `ProductImage`, `Category`, `OrderItem` |
  | `brand_image($publicPath, $seed, $w, $h)` | Ảnh trang trí: có file thật trong `public/` thì dùng, chưa có thì ảnh picsum theo hạt giống cố định | `client/home`, `auth/login`, `errors/layout`... |
  | `versioned_asset($path)` | URL CSS, JS kèm `?v=<thời điểm sửa file>` để trình duyệt không dùng bản cũ trong cache | Hai layout, `errors/layout`, `admin/orders/print`, `client/home` (nạp `home.js`), `client/products/index` (nạp `filters.js`) |
  | `wishlist_product_ids()` | Id sản phẩm khách đã thả tim; chỉ truy vấn **một lần** mỗi request (lưu vào `request()->attributes`) | `components/product-card`, `client/products/_variant-picker` |
  | `active_class($routePatterns, $class = 'active')` | Trả class khi tên route hiện tại khớp mẫu (VD `admin.products.*`), để tô đậm menu đang mở | `partials/account-nav`, `admin/partials/sidebar` |

- **Test:** `Unit/HelpersTest` (`format_vnd`, `discount_percent`).
- **TV:** TV1; TV2 thêm `wishlist_product_ids()`.

<a id="be-config"></a>
### `config/`

| File | Nội dung | Dự án đã sửa gì | TV |
|---|---|---|---|
| [`shop.php`](#be-config-shop) | Thông tin cửa hàng | File riêng của dự án | TV1; TV2, TV3 bổ sung |
| [`home.php`](#be-config-home) | Nội dung tĩnh trang chủ | File riêng của dự án | TV2 |
| `app.php` | Tên ứng dụng, môi trường, ngôn ngữ, múi giờ | `timezone` đổi thành `Asia/Ho_Chi_Minh` để giờ đơn hàng đúng giờ Việt Nam (Laravel 13 không đọc `APP_TIMEZONE` từ `.env`). Ngôn ngữ `vi`, dữ liệu giả `vi_VN` đặt trong `.env` | TV1 |
| `auth.php` | Cách đăng nhập: guard `web` dùng session, lấy user từ model `User` | Giữ mặc định | Mặc định |
| `database.php` | Kết nối CSDL | Giữ mặc định; `.env` chọn `mysql`, bảng mã `utf8mb4_unicode_ci` | Mặc định |
| `session.php` | Phiên làm việc | Giữ mặc định; `.env` chọn lưu file | Mặc định |
| `cache.php`, `queue.php` | Bộ nhớ đệm, hàng đợi | Giữ mặc định; `.env` chọn cache file, hàng đợi `sync` (chạy ngay, không cần worker) | Mặc định |
| `filesystems.php` | Ổ lưu file: `local`, `public` (ảnh tải lên), `s3` | Giữ mặc định; liên kết `public/storage` khai báo ở mục `links` | Mặc định |
| `logging.php`, `mail.php`, `services.php` | Ghi log, gửi mail, khóa dịch vụ ngoài | Giữ mặc định; `.env` chọn mail `log` (chỉ ghi vào log, không gửi thật) | Mặc định |

Các file "giữ mặc định" giống bản do Laravel tạo khi khởi tạo dự án; giá trị thay đổi đều đặt trong `.env`, mẫu xem `.env.example`.

<a id="be-config-shop"></a>
#### `config/shop.php`

- **Vai trò:** mọi thông tin cửa hàng ở một chỗ. Code luôn gọi `config('shop.x')` chứ không gọi `env()` thẳng: sau khi chạy `php artisan config:cache`, `env()` ngoài thư mục `config` trả `null`.
- **Dữ liệu:**

  | Khóa | Lấy từ `.env` | Dùng ở |
  |---|---|---|
  | `name`, `slogan`, `hotline`, `email`, `address` | `APP_NAME`, `SHOP_HOTLINE`, `SHOP_EMAIL`, `SHOP_ADDRESS` (`slogan` viết thẳng) | Layout, footer, trang liên hệ, trang lỗi, hóa đơn in, `OrderService` (hotline trong câu báo lỗi) |
  | `free_ship_threshold`, `shipping_fee` | `SHOP_FREE_SHIP_THRESHOLD` (499.000₫), `SHOP_SHIPPING_FEE` (30.000₫) | `CartService`, trang chi tiết sản phẩm, `OrderFactory`, `OrderSeeder`, `CouponSeeder` |
  | `per_page` | không | `ProductCatalogService` (12) |
  | `max_quantity_per_item` | không | `AddToCartRequest`, `UpdateCartItemRequest`, `CartService` (10; trùng với số 10 viết cứng trong `public/js/product.js`) |
  | `announcements` | không | `partials/announcement-bar` |
  | `size_chart` | không | `PageController::sizeGuide`, `partials/size-table` |
  | `team` | không | `PageController::about` |
  | `socials` | `SHOP_INSTAGRAM`, `SHOP_FACEBOOK`, `SHOP_TIKTOK` | `partials/footer`, `client/home` |
  | `bank.id`, `bank.account`, `bank.name`, `bank.qr_template` | `SHOP_BANK_ID`, `SHOP_BANK_ACCOUNT`, `SHOP_BANK_NAME` | `VietQrService` |

- **TV:** TV1 tạo ở GĐ0 (gom mọi biến `SHOP_*` của `.env`); TV3 thêm `max_quantity_per_item`; TV2 thêm `size_chart`, `team`. Chuỗi `[TV1]`...`[TV4]` trong mảng `team` là dữ liệu giữ chỗ để nhóm thay bằng tên thật, không phải thẻ thành viên.
- **Luồng:** [5](09-doc-hieu-luong-hoat-dong.md#luong-5), [6](09-doc-hieu-luong-hoat-dong.md#luong-6), [7](09-doc-hieu-luong-hoat-dong.md#luong-7), [11](09-doc-hieu-luong-hoat-dong.md#luong-11).

<a id="be-config-home"></a>
#### `config/home.php`

- **Vai trò:** nội dung tĩnh của trang chủ, đổi mà không phải sửa view.
- **Dữ liệu:** `hero_slides` (ảnh, hạt giống picsum, chú thích), `lookbook` (mỗi ảnh có các chấm hotspot trỏ tới **slug** sản phẩm, `x`, `y` tính theo % ảnh), `instagram`, `popular_searches` (từ khóa gợi ý khi mở ô tìm kiếm).
- **Được gọi bởi:** `HomeController::index` (`hero_slides`, `lookbook` qua `ProductCatalogService::lookbook()`, `instagram`), `partials/search-overlay` (`popular_searches`).
- **Luồng:** [1](09-doc-hieu-luong-hoat-dong.md#luong-1), [3](09-doc-hieu-luong-hoat-dong.md#luong-3).
- **TV:** TV2.

---

<a id="be-database"></a>
## 8. `database/`: migration, factory, seeder

Đồng bộ CSDL giữa các máy bằng `php artisan migrate:fresh --seed`, không gửi file `.sql` cho nhau. Chi tiết lệnh này chạy gì xem [Luồng 20](09-doc-hieu-luong-hoat-dong.md#luong-20). Toàn bộ thư mục do TV1 làm ở GĐ1.

### 8.1 Migration: `database/migrations/`

Mỗi file có hàm `up()` tạo bảng và `down()` xóa bảng. Laravel chạy theo **thứ tự tên file**, nên file được đánh số để bảng được tham chiếu tạo trước bảng chứa khóa ngoại. Cột, kiểu, khóa ngoại của từng bảng xem [`docs/01`](01-giai-doan-1-csdl.md) mục 7; ở đây chỉ ghi điểm cần nhớ.

| File | Bảng | Điểm cần nhớ |
|---|---|---|
| `0001_01_01_000000_create_users_table.php` | `users`, `password_reset_tokens`, `sessions` | File mặc định đã sửa: thêm `phone`, `address`, `role` (ENUM `customer`, `admin`), `is_active`; bỏ `email_verified_at` |
| `0001_01_01_000001_create_cache_table.php` | `cache`, `cache_locks` | Mặc định của Laravel, giữ nguyên |
| `0001_01_01_000002_create_jobs_table.php` | `jobs`, `job_batches`, `failed_jobs` | Mặc định của Laravel, giữ nguyên (dự án chạy hàng đợi `sync`) |
| `2026_10_14_000001_create_categories_table.php` | `categories` | `slug` duy nhất; `parent_id` tự trỏ về chính bảng, `RESTRICT`: còn danh mục con thì không xóa được cha |
| `..._000002_create_products_table.php` | `products` | `category_id` `RESTRICT`; `slug` duy nhất; giá `DECIMAL(12,0)` (tiền đồng, không phần lẻ); `thumbnail` lưu sẵn ảnh đại diện để trang danh sách khỏi phải JOIN bảng ảnh |
| `..._000003_create_product_images_table.php` | `product_images` | `CASCADE` theo sản phẩm; không có cột thời gian |
| `..._000004_create_product_variants_table.php` | `product_variants` | `CASCADE` theo sản phẩm; `unique(product_id, size, color)`; `size` là ENUM S, M, L, XL, Free; `sku` duy nhất |
| `..._000005_create_wishlists_table.php` | `wishlists` | Bảng trung gian nhiều-nhiều, `CASCADE` theo cả khách và sản phẩm |
| `..._000006_create_coupons_table.php` | `coupons` | `code` duy nhất; `used_count` đếm lượt đã dùng |
| `..._000007_create_orders_table.php` | `orders` | `user_id` `RESTRICT` (không xóa được khách đã có đơn); `coupon_id` `SET NULL`; `code` duy nhất |
| `..._000008_create_order_items_table.php` | `order_items` | `CASCADE` theo đơn; `product_variant_id` `SET NULL` để giữ lịch sử khi xóa sản phẩm; cột chụp lại tên, size, màu, ảnh, giá |
| `..._000009_create_reviews_table.php` | `reviews` | `unique(user_id, product_id)`: mỗi khách một đánh giá cho một sản phẩm |
| `..._000010_create_contacts_table.php` | `contacts` | Tin nhắn liên hệ, `is_read` |

### 8.2 Factory: `database/factories/`

Factory sinh dữ liệu giả cho test và seeder, gọi bằng `Model::factory()`. **State** là biến thể có tên của dữ liệu giả, VD `Order::factory()->completed()->create()`. Dữ liệu tiếng Việt nhờ `APP_FAKER_LOCALE=vi_VN` và các hàm riêng trong `UserFactory`.

| Factory | State | Ghi chú |
|---|---|---|
| `UserFactory` | `admin()`, `inactive()` | Hàm tĩnh `vietnameseFemaleName()`, `vietnamesePhone()`, `vietnameseAddress()` dùng lại ở `ContactFactory`, `OrderFactory` |
| `CategoryFactory` | `childOf($parent)` | |
| `ProductFactory` | `onSale($percent = 30)`, `featured()`, `inactive()` | `onSale()` tính giá sale từ giá gốc **cuối cùng** của sản phẩm (kể cả giá truyền vào lúc gọi `create()`), làm tròn nghìn đồng; TV1 sửa ở GĐ6 |
| `ProductImageFactory` | không có | |
| `ProductVariantFactory` | `outOfStock()`, `lowStock()` | |
| `CouponFactory` | `fixed()`, `expired()`, `usedUp()`, `inactive()` | Đủ các trường hợp mã không dùng được cho `CouponServiceTest` |
| `OrderFactory` | `status()`, `confirmed()`, `shipping()`, `completed()`, `cancelled()`, `bankTransfer()` | Mã đơn qua `Order::generateCode()`; phí giao hàng theo `config('shop.*')` |
| `OrderItemFactory` | `forVariant($variant)` | Chụp tên, giá từ biến thể như khi đặt hàng thật |
| `ReviewFactory` | `hidden()` | |
| `ContactFactory` | `read()` | |

### 8.3 Seeder: `database/seeders/`

Theo đúng thứ tự `DatabaseSeeder` gọi:

| File | Tạo gì | Gọi tới |
|---|---|---|
| `DatabaseSeeder.php` | `fake()->seed(20261014)` để máy nào cũng ra cùng dữ liệu; gọi 8 seeder dưới đây; không dùng `WithoutModelEvents` vì `HasSlug` cần sự kiện lưu | 8 seeder |
| `UserSeeder.php` | `admin@bloomie.test`, `khach@bloomie.test` (mật khẩu `12345678`) và vài khách ngẫu nhiên đăng ký từ 7 tới 8 tháng trước | `User::factory()` |
| `CategorySeeder.php` | Danh mục gốc (Áo, Váy/Đầm, Quần, Chân váy, Set đồ, Áo khoác, Phụ kiện, Đồ ngủ) và danh mục con | `Category::create()`, `SeedImage::category()` |
| `ProductSeeder.php` | Danh sách sản phẩm viết tay trong hằng `CATALOG`, bảng màu `COLORS`; biến thể theo size và màu, SKU `BL001-M-HONGPHAN`; hàng mới về tạo trong 20 ngày gần đây; `forceCreate()` để ghi được `created_at` | `SeedImage::product()` |
| `CouponSeeder.php` | `BLOOMIE10` (giảm 10%, tối đa 100.000₫, đơn từ 300.000₫), `FREESHIP` (giảm đúng phí giao hàng), `SUMMER50K` (giảm 50.000₫, có giới hạn lượt) | `config('shop.shipping_fee')` |
| `OrderSeeder.php` | Khách demo có đơn đủ trạng thái; đơn trong 5 ngày gần đây chờ quản trị xử lý; đơn rải 6 tháng cho biểu đồ; `used_count` của mã bằng số đơn không hủy có dùng mã | `Order::generateCode()`, `forceCreate()` |
| `ReviewSeeder.php` | Đánh giá chỉ cho sản phẩm trong đơn hoàn thành; chừa đơn hoàn thành mới nhất của khách demo để còn thử viết đánh giá | `Order::completed()`, `Review::factory()` |
| `WishlistSeeder.php` | Khách demo có sẵn vài sản phẩm yêu thích | `attach()` vào bảng `wishlists` |
| `ContactSeeder.php` | Vài tin nhắn liên hệ, có tin chưa đọc | `Contact::factory()` |
| `Support/SeedImage.php` | Chọn ảnh mẫu: có ảnh thật trong `public/images/seed/categories`, `public/images/seed/products` thì dùng, không có thì link picsum | Được gọi bởi `CategorySeeder`, `ProductSeeder` |

`database/.gitignore` bỏ qua file `*.sqlite*`; dự án dùng MySQL, còn test dùng SQLite trong bộ nhớ nên không sinh file.

**Test:** `SeedDataPagesTest` chạy toàn bộ seeder rồi mở mọi trang. **Luồng:** [20](09-doc-hieu-luong-hoat-dong.md#luong-20). **TV:** TV1.

---

<a id="be-lang"></a>
## 9. `lang/`

Laravel đọc câu thông báo theo `APP_LOCALE=vi` trong `.env`. Toàn bộ do TV1 làm ở GĐ2.

| File | Nội dung | Dùng ở |
|---|---|---|
| `lang/vi/validation.php` | Câu lỗi tiếng Việt cho mọi rule (`required`, `email`, `unique`...); mảng `attributes` đổi tên trường thành tiếng Việt (`phone` thành "Số điện thoại"); mảng `custom` cho vài trường hợp riêng | Mọi Form Request không tự khai báo `messages()` |
| `lang/vi/auth.php` | `failed` (sai email hoặc mật khẩu), `throttle` (đăng nhập sai quá nhiều), `inactive` (tài khoản bị khóa) | `LoginRequest`, `EnsureUserIsActive` |
| `lang/vi/pagination.php` | Chữ "Trước", "Sau" của nút phân trang | View phân trang của Laravel |
| `lang/vi/passwords.php` | Câu cho chức năng đặt lại mật khẩu; dự án **chưa** có chức năng quên mật khẩu, file để sẵn cho đủ bộ | Chưa dùng |
| `lang/vi.json` | Dịch các chữ tiếng Anh trong view phân trang mặc định ("Showing", "to", "of", "results") | View phân trang của Laravel |

---

<a id="be-tests"></a>
## 10. `tests/`

Cách chạy, cấu hình SQLite và giới hạn của bộ test xem [Luồng 21](09-doc-hieu-luong-hoat-dong.md#luong-21). Mỗi file test có thẻ thành viên ở chú thích đầu file. `tests/TestCase.php` là lớp cha mặc định của Laravel, đang để trống; mọi test dùng trait `LazilyRefreshDatabase`.

| File test | Kiểm tra class | Kịch bản chính | TV |
|---|---|---|---|
| `Auth/LoginControllerTest` | `LoginController`, `LoginRequest` | Khách về trang chủ, quản trị viên vào `/admin`; đổi mã phiên và CSRF token; sai mật khẩu báo tiếng Việt; lần thứ 6 trong 1 phút bị chặn dù đúng mật khẩu; tài khoản bị khóa; ghi nhớ đăng nhập; đăng xuất xóa session; `?redirect=` nội bộ và trang ngoài | TV1, TV3 |
| `Auth/RegisterControllerTest` | `RegisterController`, `RegisterRequest` | Băm mật khẩu và đăng nhập luôn; bỏ qua `role` gửi lén; trùng email; form sai báo tiếng Việt; đã đăng nhập thì bị đưa về trang chủ | TV1 |
| `Client/AccountControllerTest` | `AccountController` | Chưa đăng nhập bị chuyển; chuẩn hóa email, số điện thoại; giữ email của mình; trùng email người khác; đổi mật khẩu; sai mật khẩu cũ; mật khẩu mới trùng cũ | TV1 |
| `Client/HomeControllerTest` | `HomeController` | Trang chủ 200 (nhóm `de-bai`); ẩn sản phẩm đã tắt; ẩn hoặc hiện khối flash sale | TV2 |
| `Client/ProductControllerTest` | `Client\ProductController` | Chỉ sản phẩm đang bán; 12 sản phẩm mỗi trang giữ bộ lọc; danh mục gồm con; chuyển `?category=`; giá trị lạ; tìm theo tên; API lọc; điểm đánh giá; 404 sản phẩm ẩn; đã xem gần đây; xem nhanh | TV2 |
| `Client/SearchControllerTest` | `SearchController` | Dưới 2 ký tự trả rỗng; kết quả có giá đã định dạng | TV2 |
| `Client/ContactControllerTest` | `Client\ContactController` | Lưu tin; bắt buộc trường; nội dung quá ngắn; ô bẫy robot; tin thứ 6 trong 1 phút nhận 429 | TV2 |
| `Client/PageControllerTest` | `PageController` | Trang tĩnh có tiêu đề riêng; bảng size in đúng số trong `config/shop.php` | TV2 |
| `Client/CartControllerTest` | `CartController`, `CartService` | Thêm vào session trả HTML drawer; 422 khi vượt tồn kho, sản phẩm ẩn, thiếu biến thể; sửa, xóa dòng; ngưỡng miễn phí giao hàng; mã có trần; mã dưới mức tối thiểu; tự bỏ mã; trang giỏ | TV3 |
| `Client/CheckoutControllerTest` | `CheckoutController`, `OrderService::place()` | Chưa đăng nhập; giỏ trống; điền sẵn form; đặt hàng trừ kho và xóa giỏ; ghi nhận mã; phí giao hàng sau giảm; vượt tồn kho; mã hết lượt; số điện thoại sai; bỏ qua giá trình duyệt gửi; VietQR; không xem trang thành công của người khác. 3 test thuộc nhóm `de-bai` | TV3 |
| `Client/OrderControllerTest` | `Client\OrderController`, `OrderService::cancel()` | Chỉ đơn của mình; lọc trạng thái; chi tiết từng trạng thái; không xem đơn người khác; escape ghi chú; hủy hoàn kho (nhóm `de-bai`); không hủy đơn đã xác nhận, đơn người khác; lý do khác phải ghi rõ | TV3 |
| `Client/WishlistControllerTest` | `WishlistController` | 401 khi chưa đăng nhập; thêm; bỏ; 404 sản phẩm ẩn; trang chỉ hiện sản phẩm đang bán | TV3 |
| `Client/ReviewControllerTest` | `Client\ReviewController` | Viết khi đã nhận hàng; 403 khi chưa; thiếu số sao; sửa của mình; không sửa của người khác; form hiện đúng cho từng loại khách | TV3 |
| `Admin/DashboardControllerTest` | Nhóm route `/admin`, `DashboardController` | Khách vãng lai về đăng nhập; khách hàng nhận 403 ở mọi trang quản trị (nhóm `de-bai`); quản trị viên mở được mọi trang; đơn mới nhất | TV4 |
| `Admin/ProductControllerTest` | `Admin\ProductController`, `ProductRequest`, `ProductAdminService` | Tạo kèm biến thể, ảnh, SKU tự sinh; từ chối file không phải ảnh, ảnh quá 2MB, trùng size và màu, SKU trùng, giá sale sai; đồng bộ biến thể và thứ tự ảnh; xóa sản phẩm giữ lịch sử đơn; xóa ảnh; bật tắt; lọc sắp hết hàng; tìm theo SKU | TV4 |
| `Admin/OrderControllerTest` | `Admin\OrderController`, `OrderService::changeStatus()`, `markPaid()` | Chuyển đúng bước; từ chối nhảy bước, quay lui (nhóm `de-bai`); hoàn thành COD thì đã thanh toán; hủy hoàn kho và lượt mã; hủy cần lý do; không hủy đơn đang giao; xác nhận thanh toán; lọc mã và ngày; chỉ hiện bước hợp lệ; trang in | TV4 |
| `Admin/UserControllerTest` | `UserController` | Khóa, mở khóa; không khóa quản trị viên; tìm theo số điện thoại; chỉ liệt kê khách; lịch sử mua và tổng chi tiêu | TV4 |
| `Admin/CategoryControllerTest` | `CategoryController`, `CategoryRequest` | Tạo danh mục con có slug và ảnh; không chọn danh mục con làm cha; danh mục có con không làm con; chặn xóa khi còn sản phẩm, còn con; xóa danh mục rỗng và ảnh | TV4 |
| `Admin/CouponControllerTest` | `CouponController`, `CouponRequest` | Mã viết hoa, hết hạn tính hết ngày; mã số tiền bỏ trần; phần trăm quá 100; ngày hết hạn trước ngày bắt đầu; trùng mã; số lượt nhỏ hơn đã dùng; xóa mã giữ tiền giảm của đơn cũ | TV4 |
| `Admin/ReviewControllerTest` | `Admin\ReviewController` | Ẩn đánh giá; xóa; lọc đánh giá đã ẩn | TV4 |
| `Admin/ContactControllerTest` | `Admin\ContactController` | Đánh dấu đã đọc; xóa; trang chi tiết escape nội dung, giữ xuống dòng; lọc chưa đọc | TV4 |
| `Middleware/EnsureUserIsActiveTest` | `EnsureUserIsActive` | Khách bị khóa bị đăng xuất về trang đăng nhập; request API nhận 401 | TV1, TV4 |
| `Policies/OrderPolicyTest` | `OrderPolicy` | Chủ đơn xem được; người khác không xem, không hủy được; chỉ hủy được đơn chờ xác nhận | TV1 |
| `Policies/ReviewPolicyTest` | `ReviewPolicy` | Được viết khi có đơn hoàn thành chứa sản phẩm; từ chối với từng trạng thái đơn chưa hoàn thành, với sản phẩm khác, với đánh giá thứ hai; chỉ chủ được sửa | TV3 |
| `Services/ProductCatalogServiceTest` | `ProductCatalogService` | Lọc theo giá thực trả; size và màu cùng một biến thể; bán chạy chỉ tính đơn hoàn thành; flash sale; gợi ý; đã xem gần đây | TV2 |
| `Services/CouponServiceTest` | `CouponService` | Lý do mã không dùng được từng trường hợp; mã chưa tới ngày; thiếu bao nhiêu để đủ tối thiểu; mã lạ; giảm cố định không vượt tiền hàng; câu mô tả mã | TV3 |
| `Services/DashboardServiceTest` | `DashboardService` | So cùng kỳ; tháng không có đơn là 0; gộp danh mục con; top sản phẩm, top khách; sắp hết hàng chỉ tính sản phẩm đang bán; chỉ đếm khách hàng | TV4 |
| `Services/ImageUploadServiceTest` | `ImageUploadService` | Lưu với tên ngẫu nhiên; nhận ra file tải lên; chỉ xóa file tải lên | TV4 |
| `QueryCountTest` | Mọi trang | Số câu SQL không đổi khi dữ liệu nhiều lên (chặn N+1) ở trang khách, trang tài khoản, trang quản trị | TV1 |
| `SeedDataPagesTest` | Mọi trang + seeder | Mở mọi trang với toàn bộ dữ liệu mẫu | TV1, TV4 |
| `ErrorPagesTest` | `errors/*`, `bootstrap/app.php` | Trang 404 có thương hiệu; 403 hiện lý do; lỗi API trả JSON | TV1 |
| `Unit/Enums/OrderStatusTest` | `OrderStatus` | Chỉ 5 bước chuyển hợp lệ; trạng thái cuối; khách chỉ hủy đơn chờ; timeline 4 bước | TV1 |
| `Unit/HelpersTest` | `app/helpers.php` | `format_vnd()` dùng dấu chấm và ký hiệu ₫, bỏ được ký hiệu; `discount_percent()` làm tròn, không âm | TV1 |

---

<a id="be-root"></a>
## 11. File ở thư mục gốc và `storage/`

| File | Vai trò | Ai sửa |
|---|---|---|
| `composer.json` | Khai báo thư viện PHP: chỉ `laravel/framework`, `laravel/tinker`; bộ công cụ phát triển (`phpunit`, `pint`, `faker`, `laravel/boost`...). Dự án thêm `app/helpers.php` vào `autoload.files`. Script `composer setup` cài thư viện, tạo `.env`, sinh khóa, `migrate:fresh --seed`, `storage:link` (không có bước npm) | TV1 |
| `composer.lock` | Phiên bản chính xác của từng thư viện đã cài, để máy nào `composer install` cũng ra cùng phiên bản. Không sửa tay | Composer tự sinh |
| `.env.example` | Mẫu cấu hình có chú thích tiếng Việt: Laragon cổng 8080, `APP_LOCALE=vi`, MySQL `websitethoitrang`, các biến `SHOP_*`. Mỗi máy chép thành `.env` (file `.env` thật **không** đưa lên Git vì chứa khóa và mật khẩu) | TV1 |
| `phpunit.xml` | Cấu hình test: 2 bộ `Unit`, `Feature`; SQLite trong bộ nhớ; 3 biến chặn test đọc cache cấu hình (TV1 thêm ở GĐ6) | TV1 |
| `artisan` | Điểm vào của mọi lệnh `php artisan ...` | Mặc định |
| `README.md` | Giới thiệu, cài đặt, tài khoản demo, bảng tài liệu | TV1 |
| `.gitignore` | Không đưa lên Git: `.env`, `vendor/`, `node_modules/`, liên kết `public/storage`, file log, thư mục cấu hình riêng của từng IDE | Mặc định |
| `.gitattributes` | Chuẩn hóa xuống dòng `LF` cho mọi file văn bản, tránh Git báo đổi cả file khi nhóm dùng cả Windows và macOS | Mặc định |
| `.editorconfig` | Quy ước soạn thảo: UTF-8, thụt 4 dấu cách, xuống dòng `LF`; trình soạn thảo đọc và áp dụng tự động | Mặc định |
| `CLAUDE.md`, `AGENTS.md`, `boost.json` | Hướng dẫn cho công cụ AI hỗ trợ lập trình, sinh bởi gói `laravel/boost`; `CLAUDE.md` và `AGENTS.md` cùng nội dung. Không ảnh hưởng tới website | Công cụ sinh |
| `storage/app/.gitignore`, `storage/app/private/.gitignore`, `storage/app/public/.gitignore`, `storage/framework/.gitignore` và các thư mục con `cache`, `cache/data`, `cache/locks`, `sessions`, `testing`, `views`, `storage/logs/.gitignore` | 11 file giữ chỗ: giữ cấu trúc thư mục `storage/` trên Git nhưng bỏ qua nội dung bên trong (session, view đã biên dịch, log, ảnh tải lên). Ảnh quản trị viên tải lên nằm ở `storage/app/public` | Mặc định |

Thư mục `vendor/` (thư viện Composer cài về) và `storage/` (file sinh ra khi chạy) không sửa tay. File phía trình duyệt trong `public/` xem [phần 4](11-doc-hieu-file-giao-dien.md).
