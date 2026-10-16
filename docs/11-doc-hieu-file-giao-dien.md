# Đọc hiểu mã nguồn Bloomie · Phần 4: Từng file giao diện

> Phần này đi qua mọi file Blade trong `resources/views`, file CSS, JS và các file khác trong `public/`.
> Ý nghĩa các trường xem [phần 1, mục 6](08-doc-hieu-tong-quan.md); "Luồng N" là luồng thứ N trong [phần 2](09-doc-hieu-luong-hoat-dong.md).
> Controller nào render view nào, xem thêm ở [phần 3](10-doc-hieu-file-backend.md). Dữ liệu lấy theo mã nguồn ngày 15/10/2026.

## Đọc Blade trong 1 phút

| Cú pháp | Ý nghĩa | Ví dụ trong dự án |
|---|---|---|
| `@extends('layouts.app')` + `@section('content')` | Trang con điền nội dung vào chỗ trống `@yield('content')` của layout | Mọi trang khách |
| `@include('partials.header')` | Chèn một mảnh giao diện, mảnh đó thấy được mọi biến của trang | Header, footer, `_form` |
| `<x-product-card :product="$product" />` | Component: mảnh giao diện có tham số riêng (`@props`), file ở `components/` | Thẻ sản phẩm, ô nhập |
| `@push('scripts')` ... `@stack('scripts')` | Trang con đẩy thêm script, CSS vào vị trí layout đã chừa sẵn | Trang chủ nạp Swiper, `home.js` |
| `{{ $x }}` và `{!! $x !!}` | `{{ }}` tự escape ký tự HTML (chống XSS); `{!! !!}` in nguyên văn nên chỉ dùng **một** chỗ, sau khi đã escape bằng `e()`: `{!! nl2br(e($contact->message)) !!}` để giữ xuống dòng | Tên, ghi chú của khách; nội dung tin liên hệ ở trang quản trị |
| `@csrf`, `@method('PATCH')` | Ô ẩn chứa CSRF token; giả lập phương thức PATCH, DELETE vì form HTML chỉ gửi GET, POST | Mọi form |
| `@json($data)` | In mảng PHP thành JSON an toàn để JS đọc | `#bloomie-routes`, `#flash-messages`, `#dashboardCharts` |
| `@can('cancel', $order)` | Chỉ hiện khi policy cho phép | Form hủy đơn |

Tên view là đường dẫn file đổi `/` thành `.` và bỏ `.blade.php`: `client.products.show` là `resources/views/client/products/show.blade.php`. File bắt đầu bằng `_` là mảnh ghép, không phải trang hoàn chỉnh.

| # | Nhóm | Thư mục |
|---|---|---|
| 1 | [Layout](#fe-layouts) | `resources/views/layouts/` |
| 2 | [Partial dùng chung](#fe-partials) | `resources/views/partials/` |
| 3 | [Component](#fe-components) | `resources/views/components/` |
| 4 | [Trang khách hàng](#fe-client) | `resources/views/client/` |
| 5 | [Đăng nhập, đăng ký](#fe-auth) | `resources/views/auth/` |
| 6 | [Trang quản trị](#fe-admin) | `resources/views/admin/` |
| 7 | [Trang lỗi](#fe-errors) | `resources/views/errors/` |
| 8 | [CSS](#fe-css) | `public/css/` |
| 9 | [JavaScript](#fe-js) | `public/js/` |
| 10 | [File khác trong `public/`](#fe-public) | `public/` |

---

<a id="fe-layouts"></a>
## 1. Layout: `resources/views/layouts/`

Layout là khung HTML chung, trang con chỉ điền phần ruột. Phần TV1 phụ trách còn có [trang lỗi](#fe-errors) (khung riêng, không dùng layout này) và component [`input`, `alert`](#fe-components).

### `layouts/app.blade.php`

- **Vai trò:** khung của **mọi trang khách hàng** và trang đăng nhập, đăng ký.
- **Thành phần chính:**
  - `<head>`: thẻ `csrf-token`; khối JSON `#bloomie-routes` chứa địa chỉ API cho JS (`cart`, `cartItem`, `coupon`, `wishlistToggle` có chỗ `__ID__` để JS thay bằng id, `login`), sinh từ tên route nên JS không viết cứng URL; `<title>`, `meta description`, Open Graph cho SEO; favicon.
  - Thứ tự nạp: `partials/motion-boot` (chạy ngay) › `partials/vendor-styles` › `css/app.css` › `@stack('styles')` › `partials/vendor-scripts` (có GSAP, Lenis) › `app.js`, `motion.js`, `product.js`, `search.js`, `cart.js`, `wishlist.js` (đều `defer`, chạy đúng thứ tự) › `@stack('scripts')`.
  - `<body>`: `preloader`, `announcement-bar`, `header`, `mobile-menu`, `@yield('content')`, `footer`, rồi các khung ẩn dùng chung: `search-overlay`, `quick-view-modal`, `cart-drawer`, `toasts`, `@stack('modals')`.
- **Được dùng bởi:** 16 trang `@extends('layouts.app')` (tại thời điểm viết): mọi trang trong `client/` có route, `auth/login`, `auth/register`.
- **Dữ liệu:** `@section` `title`, `meta_description`, `og_type`, `og_image`, `body_class` (VD `has-hero` để header trong suốt trên ảnh), `content`; `@stack` `meta`, `styles`, `scripts`, `modals`. Biến `$menuCategories`, `$cartCount` do View Composer trong `AppServiceProvider` cấp.
- **Test:** mọi test mở trang khách; `QueryCountTest` (số câu SQL của layout cố định).
- **Luồng:** 0, mọi luồng phía khách.
- **TV:** TV1 dựng khung; TV2 phụ trách giao diện, thêm ô tìm kiếm, modal xem nhanh và các file JS của GĐ3; TV3 thêm drawer giỏ hàng, khối `#bloomie-routes`, `cart.js`, `wishlist.js`.

### `layouts/admin.blade.php`

- **Vai trò:** khung của trang quản trị: gọn, ít chuyển động.
- **Thành phần chính:** `partials/view-transition-guard`, `vendor-styles`, `app.css` rồi `admin.css` (dùng chung token, nút, form với trang khách), `vendor-scripts` với `withMotion = false` (chỉ Bootstrap), `app.js`, `@stack('scripts')`, rồi `admin.js` đặt **sau** stack để Chart.js của trang Tổng quan luôn chạy trước; thân trang gồm `admin/partials/sidebar`, `admin/partials/topbar`, `@yield('content')`, `partials/toasts`.
- **Được dùng bởi:** 17 view trong `admin/` (tại thời điểm viết); riêng `admin/orders/print` không dùng layout này.
- **Dữ liệu:** `@section` `title`, `page_title`, `page_actions` (nút bên phải tiêu đề), `content`. Biến `$pendingOrdersCount`, `$unreadContactsCount` do View Composer cấp cho số nhỏ cạnh menu.
- **Test:** `Admin/DashboardControllerTest::test_admin_opens_every_admin_page`, `SeedDataPagesTest`.
- **Luồng:** [14](09-doc-hieu-luong-hoat-dong.md#luong-14) tới [18](09-doc-hieu-luong-hoat-dong.md#luong-18).
- **TV:** TV4; TV2 thêm `view-transition-guard` sau lượt kiểm tra trình duyệt.

---

<a id="fe-partials"></a>
## 2. Partial dùng chung: `resources/views/partials/`

Partial là mảnh giao diện được `@include`. Hầu hết nằm trong `layouts/app`, nên có mặt ở mọi trang khách.

| File | Vai trò | Dùng ở | Dữ liệu, hook JS | Luồng | TV |
|---|---|---|---|---|---|
| `motion-boot` | Script nhỏ chạy **ngay** trong `<head>`: thêm class `js-motion` để CSS ẩn sẵn phần tử sẽ hiện dần (JS lỗi thì sau 3 giây tự gỡ, nội dung vẫn hiện); quyết định chạy preloader (chỉ lần đầu mỗi phiên, nhớ bằng `sessionStorage`, bỏ qua khi bật giảm chuyển động); nạp `view-transition-guard` | `layouts/app` | Class `js-motion`, `is-preloading`, `has-js` trên `<html>` | 0, 1 | TV2 |
| `view-transition-guard` | Bắt lỗi vô hại "Transition was aborted" của hiệu ứng chuyển trang CSS View Transitions để console sạch | `motion-boot`, `layouts/admin` | | 0 | TV2 (sửa ở GĐ4) |
| `vendor-styles` | Bootstrap 5.3.8, Bootstrap Icons 1.13.1 qua CDN, ghim phiên bản và mã băm `integrity` (SRI): file trên CDN bị sửa thì trình duyệt từ chối | Hai layout, `errors/layout`, `admin/orders/print` | | 0 | TV1 |
| `vendor-scripts` | Bootstrap bundle; nếu `withMotion` thì thêm GSAP 3.13 (kèm ScrollTrigger, SplitText) và Lenis; đều `defer` và có SRI | Hai layout | Tham số `withMotion` | 0 | TV1 |
| `preloader` | Chữ BLOOMIE trượt lên rồi màn hồng kéo lên, chạy hoàn toàn bằng CSS (mục 11) | `layouts/app` | `config('shop.slogan')` | 1 | TV2 |
| `announcement-bar` | Thanh chữ chạy trên cùng bằng CSS (mục 08), trình đọc màn hình chỉ đọc một lần | `layouts/app` | `config('shop.announcements')` | 1 | TV2 |
| `header` | Logo, menu, tìm kiếm, tài khoản, giỏ; trong suốt trên trang có hero, cuộn xuống ẩn, cuộn lên hiện (`motion.js`); menu tài khoản khác nhau giữa khách vãng lai, khách, quản trị viên | `layouts/app` | `$menuCategories`, `$cartCount`; `data-site-header`, `data-mega`, `data-search-open`, `data-cart-open`, `data-cart-count` | 1, 3, 5, 12 | TV2 |
| `mega-menu` | Bảng danh mục 2 cấp mở khi rê chuột hoặc Tab, ảnh minh họa đổi theo cột | `header` | `$menuCategories`; `data-mega-panel`, `data-mega-preview` | 1 | TV2 |
| `mobile-menu` | Menu điện thoại (offcanvas trượt từ trái), danh mục xếp gọn, liên kết tài khoản | `layouts/app` | `data-lenis-prevent` cho phép cuộn bên trong khi bật Lenis | 1, 12 | TV2 |
| `footer` | Bản tin, liên kết, liên hệ, mạng xã hội, chữ BLOOMIE cỡ lớn | `layouts/app` | `config('shop.*')`; form `data-newsletter-form` (`app.js` chỉ kiểm định dạng email, chưa lưu CSDL) | 11 | TV2 |
| `search-overlay` | Ô tìm kiếm toàn màn hình; không có JS vẫn là form GET tới `/san-pham?q=` | `layouts/app` | `config('home.popular_searches')`; `data-search-overlay`, `data-suggest-url`, `data-search-input`, `data-search-results` | 3 | TV2 |
| `quick-view-modal` | Khung modal "Xem nhanh" rỗng, nội dung do `product.js` tải vào | `layouts/app` | `data-quick-view-modal`, `data-quick-view-body` | 4 | TV2 |
| `cart-drawer` | Giỏ trượt từ phải (offcanvas). Nội dung **không** render sẵn vì cần truy vấn CSDL; `cart.js` tải khi mở lần đầu | `layouts/app` | `data-cart-drawer`, `data-cart-content`, `data-cart-view="drawer"`, `data-cart-status` (aria-live) | 5, 6 | TV3 |
| `toasts` | Khung chứa toast; in flash message của session vào `#flash-messages` bằng `@json()` để `app.js` hiện | Hai layout | `data-toast-stack` | 19 | TV1 |
| `account-nav` | Menu bên trái các trang tài khoản (hồ sơ, đơn hàng, yêu thích, đăng xuất), tô đậm mục đang mở bằng `active_class()` | `client/account/edit`, `orders/index`, `orders/show`, `client/wishlist/index` | | 8, 9, 13 | TV1 |
| `size-table` | Bảng số đo S tới XL | `client/pages/size-guide`, mục "Bảng size" trong accordion của `client/products/show` | `config('shop.size_chart')` | 4, 11 | TV2 |

---

<a id="fe-components"></a>
## 3. Component: `resources/views/components/`

Component gọi bằng thẻ `<x-ten>`, nhận tham số khai báo trong `@props`. Thuộc tính không khai báo (`class`, `required`...) được chuyển thẳng xuống thẻ HTML qua `$attributes`.

| Component | Cách gọi | Vai trò | Dùng ở | TV |
|---|---|---|---|---|
| [`product-card`](#fe-product-card) | `<x-product-card :product="$product" />` | Thẻ sản phẩm | Trang chủ, danh sách, chi tiết (liên quan, đã xem), yêu thích | TV2 |
| [`input`](#fe-input) | `<x-input name="email" type="email" label="Email" />` | Ô nhập có nhãn, giữ giá trị cũ, hiện lỗi | Mọi form | TV1 |
| `alert` | `<x-alert type="error" dismissible>...</x-alert>` | Hộp thông báo nằm cố định trong trang (khác toast tự tắt); `type` là `success`, `error`, `warning`, `info`; nút đóng có `data-dismiss-alert` | Giỏ, thanh toán, liên hệ, form đánh giá, form sản phẩm và chi tiết đơn quản trị | TV1 |
| `price` | `<x-price :price="..." :sale-price="..." show-percent />` | Giá sale màu hồng đậm và giá gốc gạch ngang, có thể kèm nhãn "-30%"; định dạng bằng `format_vnd()` | Thẻ sản phẩm, chi tiết, xem nhanh, giỏ, trang chủ, bảng sản phẩm quản trị | TV2 |
| `breadcrumb` | `<x-breadcrumb :items="['Sản phẩm' => route('products.index'), 'Đầm' => null]" />` | Đường dẫn "Trang chủ / ..." kèm dữ liệu cấu trúc `BreadcrumbList` (JSON-LD) cho Google | Danh sách, chi tiết, giỏ, liên hệ, trang tĩnh | TV2 |
| `empty-state` | `<x-empty-state icon="bi-heart" title="..." :action-url="..." action-label="...">` | Khối "chưa có gì" có biểu tượng, lời nhắn, nút | Giỏ trống, chưa có đơn, chưa có yêu thích, không tìm thấy sản phẩm, chưa có đánh giá | TV2 |
| `rating-stars` | `<x-rating-stars :value="4.5" size="sm" />` | 5 ngôi sao đầy, nửa, rỗng; trình đọc màn hình đọc "4,5 trên 5 sao" | Chi tiết sản phẩm, quản trị đánh giá | TV2 |
| `status-badge` | `<x-status-badge :status="$order->status" />` | Nhãn trạng thái đơn: chữ từ `OrderStatus::label()`, màu từ `badgeClass()` (CSS mục 07) | Đơn của tôi, các trang đơn hàng và khách hàng quản trị, Tổng quan | TV3 |

<a id="fe-product-card"></a>
### `components/product-card.blade.php`

- **Vai trò:** **bản mẫu duy nhất** của thẻ sản phẩm. API lọc trả HTML render từ chính component này nên thẻ lúc tải trang và lúc lọc AJAX giống hệt nhau.
- **Thành phần chính:** ảnh tỉ lệ 3:4, rê chuột thì hiện ảnh thứ hai; nhãn NEW, giảm giá, hết hàng; trái tim (`data-wishlist-toggle`, `data-product-id`, tô đỏ theo `wishlist_product_ids()`); nút xem nhanh (`data-quick-view` chứa URL `api.products.quick-view`); thanh size nhanh từ `Product::quickAddVariants()`, mỗi nút có `data-add-to-cart` và `data-variant-id`; tên, `<x-price>`, chấm màu.
- **Được dùng bởi:** `client/home`, `client/products/_results`, `client/products/show`, `client/wishlist/index`.
- **Dữ liệu:** `$product` **phải** nạp sẵn `images` và `variants` (`ProductCatalogService::CARD_RELATIONS`), nếu không mỗi thẻ tự truy vấn thêm (N+1) và `preventLazyLoading` báo lỗi.
- **Test:** `Client/ProductControllerTest`, `Client/HomeControllerTest`, `QueryCountTest`.
- **Luồng:** [1](09-doc-hieu-luong-hoat-dong.md#luong-1), [2](09-doc-hieu-luong-hoat-dong.md#luong-2), [4](09-doc-hieu-luong-hoat-dong.md#luong-4), [5](09-doc-hieu-luong-hoat-dong.md#luong-5), [9](09-doc-hieu-luong-hoat-dong.md#luong-9).
- **TV:** TV2.

<a id="fe-input"></a>
### `components/input.blade.php`

- **Vai trò:** ô nhập chuẩn của cả dự án: nhãn, ô nhập (hoặc `textarea`), chữ gợi ý, lỗi ngay dưới ô.
- **Thành phần chính:** đổi tên dạng mảng `variants[0][size]` thành khóa chấm `variants.0.size` để lấy đúng lỗi và `old()`; lấy lỗi từ túi lỗi `bag` (mặc định `default`, form đổi mật khẩu dùng `updatePassword`); **không bao giờ** điền lại mật khẩu; gắn `aria-invalid`, `aria-describedby` cho trình đọc màn hình; ô mật khẩu có nút ẩn hiện `data-toggle-password` (`app.js`).
- **Được dùng bởi:** form đăng nhập, đăng ký, hồ sơ, thanh toán, liên hệ, hủy đơn, đánh giá, công cụ chọn size, các form quản trị.
- **Dữ liệu:** `@props`: `name`, `label`, `type`, `value`, `bag`, `help`, `error`.
- **Test:** gián tiếp qua các test kiểm tra câu lỗi tiếng Việt, VD `Auth/RegisterControllerTest::test_rejects_invalid_form_with_vietnamese_message`.
- **Luồng:** [12](09-doc-hieu-luong-hoat-dong.md#luong-12), [13](09-doc-hieu-luong-hoat-dong.md#luong-13), [19](09-doc-hieu-luong-hoat-dong.md#luong-19).
- **TV:** TV1.

---

<a id="fe-client"></a>
## 4. Trang khách hàng: `resources/views/client/`

Mọi trang ở đây `@extends('layouts.app')`, trừ các mảnh `_...` được trang khác hoặc API render.

### 4.1 Trang chủ: `client/home.blade.php`

- **Vai trò:** trang chủ, các khối theo đúng thứ tự đề bài yêu cầu: hero slideshow › danh mục nổi bật › Hàng mới về › Shop the look › Flash sale › Bán chạy nhất › #BloomieGirls (Instagram). Thanh thông báo, header, bản tin, footer nằm trong layout.
- **Thành phần chính:** `@push('styles')`, `@push('scripts')` nạp Swiper 11.2.10 và `home.js` chỉ ở trang này; sản phẩm vẽ bằng `<x-product-card>`; chấm hotspot lookbook mở thẻ nhỏ có nút size `data-add-to-cart`; đồng hồ flash sale `data-countdown`.
- **Được dùng bởi:** `HomeController::index`.
- **Dữ liệu:** `$heroSlides`, `$featuredCategories`, `$newArrivals`, `$looks`, `$flashSaleProducts`, `$flashSaleSecondsLeft`, `$bestSellers`, `$instagramPosts`; hook `data-hero-swiper`, `data-product-carousel`, `data-lookbook`, `data-hotspot`, `data-countdown`, `data-reveal`, `data-split`.
- **Test:** `Client/HomeControllerTest`.
- **Luồng:** [1](09-doc-hieu-luong-hoat-dong.md#luong-1).
- **TV:** TV2.

### 4.2 Sản phẩm: `client/products/`

#### `index.blade.php`

- **Vai trò:** trang danh sách dùng chung cho `/san-pham` và `/danh-muc/{slug}`.
- **Thành phần chính:** tiêu đề, dãy chip danh mục cùng cấp, tổng số sản phẩm (`data-listing-total`), nút đổi lưới 2, 3, 4 cột (`data-grid-cols`), cột lọc `_filters` (trên điện thoại là offcanvas `#filterPanel`), vùng kết quả `data-product-results` chứa `_results`; `@push('scripts')` nạp `filters.js`.
- **Được dùng bởi:** `Client\ProductController::index`, `category` (qua hàm riêng `listing()`).
- **Dữ liệu:** `$products`, `$filters`, `$activeFilters`, `$category`, `$pageUrl`, `$title` và các lựa chọn lọc từ `ProductCatalogService::filterOptions()`.
- **Test:** `Client/ProductControllerTest`.
- **Luồng:** [2](09-doc-hieu-luong-hoat-dong.md#luong-2).
- **TV:** TV2.

#### `show.blade.php`

- **Vai trò:** trang chi tiết sản phẩm. Máy tính: cột ảnh xếp dọc, phóng to theo vị trí chuột, cột thông tin dính khi cuộn; điện thoại: ảnh vuốt ngang.
- **Thành phần chính:** `<x-breadcrumb>`, gallery (`data-gallery`, `data-zoom`), điểm đánh giá `<x-rating-stars>`, `<x-price show-percent>`, `_variant-picker`, accordion 4 mục "Mô tả", "Chất liệu & bảo quản", "Bảng size" (`partials/size-table`), "Giao hàng & đổi trả", khối đánh giá `#reviews` (phân bố số sao, 6 đánh giá mới nhất), `_review-form`, sản phẩm liên quan, đã xem gần đây. `@push('meta')` thêm dữ liệu cấu trúc `Product` (JSON-LD); `og_type`, `og_image` cho chia sẻ mạng xã hội.
- **Được dùng bởi:** `Client\ProductController::show`.
- **Dữ liệu:** `$product`, `$reviewSummary`, `$related`, `$recentlyViewed`; `config('shop.free_ship_threshold')`, `shipping_fee` cho dòng chính sách giao hàng.
- **Test:** `Client/ProductControllerTest`, `Client/ReviewControllerTest` (form đánh giá).
- **Luồng:** [4](09-doc-hieu-luong-hoat-dong.md#luong-4), [10](09-doc-hieu-luong-hoat-dong.md#luong-10).
- **TV:** TV2; TV3 gắn `_review-form` vào chỗ TV2 chừa sẵn.

| Mảnh ghép | Vai trò | Dùng ở | Dữ liệu, hook JS | TV |
|---|---|---|---|---|
| `_filters` | Form lọc: danh mục, giá, size, màu, đang giảm, sắp xếp. `action` luôn là `/san-pham`: không có JS vẫn lọc được bằng GET | `index` | `data-filter-form`, `data-api-url` (API lọc), `data-page-url`, `data-filter-control` (đổi danh mục thì `data-url` là trang danh mục) | TV2 |
| `_results` | Chip bộ lọc đang áp, lưới `<x-product-card>`, phân trang, khối trống | `index` (lần tải đầu) và `ProductController::filter` (API) | `data-product-grid`, `data-filter-pagination` | TV2 |
| `_variant-picker` | Chọn màu, size, số lượng, nút thêm vào giỏ, trái tim, link hướng dẫn chọn size | `show`, `_quick-view` | In danh sách biến thể vào `data-variants` (JSON) cho `product.js`; `data-add-to-cart`, `data-qty-input`, `data-wishlist-toggle`. Cần nạp sẵn `$product->variants` | TV2 |
| `_quick-view` | Nội dung rút gọn của trang chi tiết trong modal xem nhanh | `ProductController::quickView` trả HTML này | `$product` | TV2 |
| `_review-form` | Khung đánh giá 4 trạng thái: khách vãng lai thấy link đăng nhập kèm `?redirect=` quay lại đúng khung `#review-form`; đã viết thì form sửa (`PUT reviews.update`); được viết thì form mới (`POST reviews.store`); chưa đủ điều kiện thì hiện lý do | `show` | `$userReview`, `$reviewPermission` do View Composer cấp | TV3 |

### 4.3 Giỏ hàng và thanh toán: `client/cart/`, `client/checkout/`

#### `cart/_content.blade.php`

- **Vai trò:** **một** file nội dung giỏ dùng cho 3 nơi, chọn bằng biến `$view`: `drawer` (giỏ trượt: sửa số lượng, xóa, tổng, nút thanh toán), `page` (trang `/gio-hang`: thêm ô mã giảm giá), `checkout` (cột tóm tắt trang thanh toán: không sửa số lượng, có ô mã giảm giá và nút "Đặt hàng").
- **Thành phần chính:** câu thông báo khi giỏ tự thay đổi (`notices`, hiện bằng `<x-alert>`); thanh "còn X₫ nữa được miễn phí giao hàng" (`data-free-ship-progress`); từng dòng (`data-cart-line`, nút `data-cart-step`, ô `data-cart-qty` có `max` = `max_quantity`, nút `data-cart-remove`); form mã (`data-coupon-form`, lỗi ở `data-coupon-error`, bỏ mã `data-coupon-remove`); bảng tiền; ở bản `checkout`, nút "Đặt hàng" nằm **ngoài** thẻ form và gắn vào form bằng `form="checkoutForm"`.
- **Được dùng bởi:** `client/cart/index`, `client/checkout/index` (`@include`); `CartController` render lại file này trong mọi phản hồi API để `cart.js` thay HTML.
- **Dữ liệu:** `$cart` (kết quả `CartService::summary()`), `$view`, `$addedVariantId` (làm nổi dòng vừa thêm).
- **Test:** `Client/CartControllerTest`.
- **Luồng:** [5](09-doc-hieu-luong-hoat-dong.md#luong-5), [6](09-doc-hieu-luong-hoat-dong.md#luong-6), [7](09-doc-hieu-luong-hoat-dong.md#luong-7).
- **TV:** TV3.

| File | Vai trò | Được dùng bởi | Dữ liệu, hook JS | Luồng | TV |
|---|---|---|---|---|---|
| `cart/index` | Trang `/gio-hang`: thanh bước, `_content` bản `page` | `CartController::index` | Khung `data-cart-content` `data-cart-view="page"` | 6 | TV3 |
| `checkout/index` | Trang `/thanh-toan`: cột trái form `#checkoutForm` (người nhận điền sẵn từ hồ sơ, phương thức thanh toán có biểu tượng và câu giải thích); cột phải `_content` bản `checkout`. Form không gửi giá | `CheckoutController::index` | `$cart`, `$user`, `$paymentMethods`; `data-cart-view="checkout"` | 7 | TV3 |
| `checkout/success` | Trang đặt hàng thành công: mã đơn có nút sao chép, khối VietQR nếu cần, sản phẩm, bảng tiền | `CheckoutController::success` | `$order`, `$qrUrl`, `$bank`; `data-copy` | 7 | TV3 |
| `checkout/_steps` | Thanh 3 bước Giỏ hàng › Thanh toán › Hoàn tất | `cart/index`, `checkout/index`, `checkout/success` | `$current` (1, 2, 3) | 6, 7 | TV3 |
| `checkout/_vietqr` | Ảnh QR, ngân hàng, số tài khoản, số tiền, nội dung chuyển khoản, nút sao chép | `checkout/success`, `account/orders/show` | `$order`, `$qrUrl`, `$bank`; `data-copy` (xử lý trong `cart.js`) | 7, 8 | TV3 |

### 4.4 Tài khoản và yêu thích: `client/account/`, `client/wishlist/`

| File | Vai trò | Được dùng bởi | Dữ liệu, hook JS | Luồng | TV |
|---|---|---|---|---|---|
| `account/edit` | Hồ sơ và đổi mật khẩu trên một trang; form mật khẩu dùng túi lỗi `updatePassword` | `AccountController::edit` | `$user` | 13 | TV1 |
| `account/orders/index` | "Đơn hàng của tôi": tab theo trạng thái kèm số đơn, thẻ đơn, phân trang, khối trống | `Client\OrderController::index` | `$orders`, `$counts`, `$currentStatus` | 8 | TV3 |
| `account/orders/show` | Chi tiết đơn: timeline, VietQR (đơn chuyển khoản chưa trả), sản phẩm, tiền, người nhận, lý do hủy nếu đã hủy; form hủy chỉ hiện khi `@can('cancel', $order)`, có `data-confirm` | `Client\OrderController::show` | `$order`, `$qrUrl`, `$bank`, `$reviewedProductIds`, `$cancelReasons` | 8 | TV3 |
| `account/orders/_timeline` | 4 bước lấy từ `OrderStatus::flow()`; đơn đã hủy thì thay bằng khối "Đơn hàng đã hủy" kèm giờ hủy và lý do. CSDL không lưu lịch sử từng lần đổi trạng thái nên chỉ có giờ đặt và giờ cập nhật gần nhất | `account/orders/show`, `admin/orders/show` | `$order` | 8, 17 | TV3 |
| `account/orders/_items` | Dòng hàng hiện bằng **dữ liệu chụp lại** trong `order_items`; đơn hoàn thành có nút "Viết đánh giá" hoặc "Sửa đánh giá" | `account/orders/show`, `checkout/success` | `$order`, tùy chọn `$reviewedProductIds` | 7, 8, 10 | TV3 |
| `account/orders/_totals` | Bảng tiền đọc đúng số đã chốt trong bảng `orders`, không tính lại theo giá hiện tại | `account/orders/show`, `checkout/success`, `admin/orders/show` | `$order` (nạp `coupon`) | 7, 8, 17 | TV3 |
| `wishlist/index` | Lưới `<x-product-card>` các sản phẩm yêu thích; bỏ tim thì `wishlist.js` làm mờ rồi gỡ thẻ | `WishlistController::index` | `$products`; `data-wishlist-page`, `data-wishlist-total` | 9 | TV3 |

### 4.5 Trang tĩnh, liên hệ, trang mẫu giao diện

| File | Vai trò | Được dùng bởi | Dữ liệu, hook JS | Luồng | TV |
|---|---|---|---|---|---|
| `pages/about` | Giới thiệu thương hiệu, cam kết, nhóm thực hiện | `PageController::about` | `$team` | 11 | TV2 |
| `pages/size-guide` | Bảng số đo (`partials/size-table`), cách đo, công cụ gợi ý size theo chiều cao và cân nặng viết bằng script ngay trong trang (`@push('scripts')`) | `PageController::sizeGuide` | `$sizeChart`; `data-size-finder` mang bảng số đo dạng JSON | 11 | TV2 |
| `contact` | Form liên hệ; đã đăng nhập thì điền sẵn họ tên, email, số điện thoại; ô bẫy `website` ẩn bằng CSS (`.hp-field`) | `Client\ContactController::create` | `auth()->user()`, `config('shop.address')`, `hotline`, `email` | 11 | TV2 |
| `design-system` | Trang mẫu gom mọi màu, chữ, nút, form, component, hiệu ứng để cả nhóm làm giao diện đồng bộ và chụp ảnh báo cáo; chỉ có khi `APP_ENV=local` | `Route::view('/design-system', ...)` | Script demo trong `@push('scripts')` (`data-demo-toast`, `data-demo-loading`) | 0 | TV2 |

---

<a id="fe-auth"></a>
## 5. Đăng nhập, đăng ký: `resources/views/auth/`

| File | Vai trò | Được dùng bởi | Dữ liệu | Luồng | TV |
|---|---|---|---|---|---|
| `login` | Trang chia đôi ảnh và form; form `novalidate` để mọi lỗi là câu tiếng Việt từ server; ô "Ghi nhớ đăng nhập"; khi `APP_ENV=local` hiện 2 tài khoản demo | `LoginController::create` | `config('shop.slogan')`, `brand_image()` | 12 | TV1 |
| `register` | Form họ tên, email, số điện thoại (không bắt buộc), mật khẩu, nhập lại mật khẩu | `RegisterController::create` | | 12 | TV1 |

---

<a id="fe-admin"></a>
## 6. Trang quản trị: `resources/views/admin/`

Mọi trang (trừ `orders/print` và các mảnh `_...`, `partials/`) `@extends('layouts.admin')`. Các trang danh sách có thanh lọc với ô `data-auto-submit` (`admin.js` gửi form ngay khi đổi lựa chọn). Nút xóa, khóa, đổi trạng thái là form có `data-confirm` để `app.js` hỏi lại.

| File | Vai trò | Được dùng bởi | Dữ liệu, hook JS | Luồng | TV |
|---|---|---|---|---|---|
| `dashboard` | 4 thẻ số liệu đếm tăng dần (`data-count-up`), biểu đồ đường doanh thu 6 tháng (`#revenueChart`), biểu đồ tròn khuyết theo danh mục (`#categoryChart`), top sản phẩm, top khách, đơn mới nhất. `@push('scripts')` nạp Chart.js 4.5.1; số liệu biểu đồ in vào `#dashboardCharts` bằng `@json()` | `DashboardController::index` | `$cards`, `$revenueByMonth`, `$revenueByCategory`, `$topProducts`, `$topCustomers`, `$latestOrders` | 14 | TV4 |
| `partials/sidebar` | Menu trái; màn hình lớn cố định, màn hình nhỏ thành menu trượt (`offcanvas-lg`); số đơn chờ, tin chưa đọc | `layouts/admin` | `$pendingOrdersCount`, `$unreadContactsCount`, `active_class()` | 14 | TV4 |
| `partials/topbar` | Tiêu đề trang, nút thao tác, menu tài khoản, đăng xuất | `layouts/admin` | `@yield('page_title')`, `@yield('page_actions')` | 14 | TV4 |
| `partials/delete-button` | Nút xóa dùng chung: form `POST` + `@method('DELETE')` + `data-confirm` | Các trang danh sách, `products/edit`, `contacts/show` | `$action`, `$confirm`, tùy chọn `$label`, `$title` | 16 | TV4 |
| `products/index` | Bảng sản phẩm: ảnh, giá, tổng tồn kho, cảnh báo sắp hết, nút bật tắt "Đang bán", "Nổi bật" (form `PATCH` nhỏ) | `Admin\ProductController::index` | `$products`, `$categories`, `$filters` | 15 | TV4 |
| `products/create`, `products/edit` | Trang thêm, sửa; đều `@include('admin.products._form')`; trang sửa có thêm nút xóa sản phẩm | `create()`, `edit()` | `$product`, `$categories` | 15 | TV4 |
| `products/_form` | Form `multipart`: thông tin, giá, danh mục, công tắc; bảng biến thể (thẻ `template` có `data-variant-template`, nút `data-variant-add`); quản lý ảnh (`data-image-manager`, nút `data-image-move`, ô ẩn `image_order[]`, form xóa ảnh riêng); ô tải ảnh mới có xem trước (`data-upload-input`, `data-upload-preview`) | `products/create`, `products/edit` | `$product`, `$categories` | 15 | TV4 |
| `products/_variant-row` | Một dòng biến thể: size, màu, mã màu, SKU, tồn kho, nút xóa (`data-variant-remove`) | `products/_form` (cả trong thẻ template với `$index = '__INDEX__'`) | `$index`, `$row` | 15 | TV4 |
| `orders/index` | Tab trạng thái kèm số đơn, lọc mã đơn, khoảng ngày, phương thức thanh toán; bảng đơn | `Admin\OrderController::index` | `$orders`, `$counts`, `$filters` | 17 | TV4 |
| `orders/show` | Chi tiết đơn: dùng lại `_timeline`, `_totals` của TV3; chỉ hiện nút cho `OrderStatus::nextStatuses()`; form hủy có ô lý do; form xác nhận đã nhận tiền; lỗi từ server hiện ở `<x-alert>`; nút mở trang in | `Admin\OrderController::show` | `$order` | 17 | TV4 |
| `orders/print` | Hóa đơn in khổ A4, trang HTML riêng không dùng layout quản trị; nút "In hóa đơn" gọi `window.print()` | `Admin\OrderController::print` | `$order`, `config('shop.*')` | 17 | TV4 |
| `users/index` | Bảng khách: số đơn, tổng chi tiêu, trạng thái, nút khóa nhỏ | `UserController::index` | `$users`, `$filters` | 18 | TV4 |
| `users/show` | Hồ sơ khách, số đơn theo trạng thái, tổng chi tiêu, lịch sử đơn, nút khóa | `UserController::show` | `$user`, `$orders`, `$countsByStatus`, `$totalSpent` | 18 | TV4 |
| `users/_toggle` | Form `PATCH` khóa, mở khóa kèm câu hỏi xác nhận nói rõ hậu quả | `users/index`, `users/show` | `$user`, tùy chọn `$compact` | 18 | TV4 |
| `categories/index` | Cây danh mục 2 cấp kèm số sản phẩm; nút xóa chỉ hiện khi danh mục rỗng | `CategoryController::index` | `$categories` | 16 | TV4 |
| `categories/create`, `categories/edit`, `categories/_form` | Form danh mục: tên, slug, danh mục cha, thứ tự, ảnh có xem trước (`data-image-input`, `data-image-preview`) | `CategoryController::create`, `edit` | `$category`, `$parents` | 16 | TV4 |
| `coupons/index` | Bảng mã: loại, giá trị, lượt dùng, cột "Tình trạng" tính ngay từ dữ liệu của mã | `CouponController::index` | `$coupons` | 16 | TV4 |
| `coupons/create`, `coupons/edit`, `coupons/_form` | Form mã; chọn loại số tiền thì ẩn ô "giảm tối đa" (`data-coupon-type`, `data-percent-only`) | `CouponController::create`, `edit` | `$coupon` | 16 | TV4 |
| `reviews/index` | Bảng đánh giá có sao, nút ẩn hiện, nút xóa, lọc | `Admin\ReviewController::index` | `$reviews`, `$filters` | 16 | TV4 |
| `contacts/index`, `contacts/show` | Danh sách tin (chưa đọc lên đầu); trang đọc tin giữ xuống dòng, trả lời bằng link `mailto:`, đánh dấu đã đọc, xóa | `Admin\ContactController::index`, `show` | `$contacts`, `$contact` | 16 | TV4 |

---

<a id="fe-errors"></a>
## 7. Trang lỗi: `resources/views/errors/`

Laravel tự tìm view trùng mã HTTP (`errors/404.blade.php` cho lỗi 404) khi request thường gặp lỗi; request `fetch` nhận JSON (xem [Luồng 19](09-doc-hieu-luong-hoat-dong.md#luong-19)). Xem trước từng trang tại `/xem-trang-loi/{mã}` khi `APP_ENV=local`. Toàn bộ do TV1 làm.

| File | Khi nào | Điểm riêng |
|---|---|---|
| `layout` | Khung chung | **Không** kế thừa `layouts.app` vì layout đó truy vấn CSDL: trang 500 phải hiện được cả khi CSDL hỏng. Có logo, mã lỗi lớn, tiêu đề, lời nhắn, nút về trang chủ, xem sản phẩm, hotline |
| `403` | Đã đăng nhập nhưng không đủ quyền | Hiện lý do truyền vào `abort(403, '...')`; câu mặc định tiếng Anh của Laravel được thay bằng câu tiếng Việt |
| `404` | Không tìm thấy trang, sản phẩm | |
| `419` | CSRF token hết hạn (form để quá lâu) | Nút quay lại trang trước |
| `429` | Gửi quá nhiều lần (`throttle`) | Đọc header `Retry-After` để nói số giây phải chờ |
| `500` | Lỗi server | Chỉ hiện khi `APP_DEBUG=false` |

**Test:** `ErrorPagesTest`.

---

<a id="fe-css"></a>
## 8. CSS: `public/css/`

Không dùng Tailwind, không bước build: 2 file CSS viết tay, nạp thẳng qua `versioned_asset()`. Tìm một mục trong VS Code bằng `Ctrl+F` gõ `---------- 23.` (dấu mục của `app.css`).

### `public/css/app.css`

- **Vai trò:** design system "Soft Editorial" của toàn website, dùng cả ở trang quản trị (nút, form, badge, token).
- **Quy tắc chung** (ghi ở đầu file): viết cho điện thoại trước rồi mở rộng bằng `@media (min-width)`; chỉ animate `transform`, `opacity` (riêng màn kéo ảnh dùng `clip-path`) để giữ 60 khung hình mỗi giây; trạng thái **ẩn** của hiệu ứng chỉ áp dụng khi `<html>` có class `js-motion` do JS thêm, nên JS lỗi thì nội dung vẫn hiện; màu, chữ, khoảng cách lấy từ biến CSS ở mục 01 (đổi một chỗ là đổi toàn trang); tên class kiểu BEM (`.product-card__name`, `.btn-bloom--outline`).
- **Được nạp bởi:** `layouts/app`, `layouts/admin`, `errors/layout`, `admin/orders/print`.
- **TV:** TV2 viết mục 01 tới 28 và 35; TV3 viết mục 29 tới 34.

| Mục | Nội dung, khối class chính | Dùng ở | TV |
|---|---|---|---|
| 01 Tokens | Biến màu (`--rose-deep`, `--blush-*`, `--ink`, `--sage`...), phông chữ, bo góc, bóng, khoảng cách, thời gian chuyển động | Mọi file CSS | TV2 |
| 02 Nền tảng | `body`, link, `.skip-link` (bỏ qua menu bằng bàn phím) | Hai layout | TV2 |
| 03 Chữ | Tiêu đề, `.display-hero`, `.page-title`, `.eyebrow`, `.section-head` | Mọi trang | TV2 |
| 04 Bố cục | `.container-bloom`, `.section`, `.page-header`, `.bloom-card`, `.form-grid` | Mọi trang | TV2 |
| 05 Nút & link | `.btn-bloom` và các biến thể, `.icon-btn`, `.link-underline` | Mọi trang, cả quản trị | TV2 |
| 06 Form | `.field`, `.form-control`, `.form-select`, `.choice-chip`, `.color-dot` | Mọi form | TV2 |
| 07 Nhãn & trạng thái | `.badge-tag`, `.stock-note`, `.status-badge` và màu `.status-pending`... | Thẻ sản phẩm, đơn hàng | TV2 |
| 08 Chữ chạy & thanh thông báo | `.marquee`, `.announcement-bar` | `announcement-bar`, `footer` | TV2 |
| 09 Header & menu | `.site-header`, `.main-nav`, `.mega-menu`, `.mobile-menu`, `.bloom-dropdown`, `.cart-count` | `header`, `mega-menu`, `mobile-menu` | TV2 |
| 10 Footer | `.site-footer`, `.footer-newsletter`, `.footer-wordmark` | `footer` | TV2 |
| 11 Preloader | `.preloader`, `.is-preloading`, chạy hoàn toàn bằng CSS, tổng 1,2 giây | `preloader`, `motion-boot` | TV2 |
| 12 Toast & hộp xác nhận | `.toast-stack`, `.bloom-toast`, `.bloom-modal` | `toasts`, `Bloomie.confirm()`, modal xem nhanh | TV2 |
| 13 Component | `.bloom-alert`, `.empty-state`, `.price` | `components/*` | TV2 |
| 14 Xác thực & tài khoản | `.auth-split`, `.auth-card`, `.account-layout`, `.account-nav` | `auth/*`, `client/account/*`, `wishlist` | TV2 |
| 15 Trang lỗi | `.error-page`, `.error-shell` | `errors/layout` | TV2 |
| 16 Hero trang chủ | `.hero`, `.scroll-cue`, khối cam kết `.pillars` | `client/home`, `pages/about` | TV2 |
| 17 Chuyển động | Trạng thái ẩn của `[data-reveal]` chỉ khi có `.js-motion`, `.split-line`, `.skeleton` (khung xương), hiệu ứng mờ khi chuyển trang `@view-transition` | Mọi trang có hiệu ứng | TV2 |
| 18 Trang mẫu giao diện | `.ds-*` | `client/design-system` | TV2 |
| 20 Breadcrumb & chip | `.breadcrumb-bloom`, `.chip-nav`, `.chip` | `breadcrumb`, danh sách, tìm kiếm | TV2 |
| 21 Thẻ sản phẩm | `.product-card`, thanh size nhanh, `.hotspot-card` | `product-card`, lookbook | TV2 |
| 22 Lưới & trang danh sách | `.product-grid` (2, 3, 4 cột), `.product-skeleton`, `.filters`, `.pagination`, `.active-filters` | `client/products/index`, `_filters`, `_results` | TV2 |
| 23 Chi tiết sản phẩm | `.product-detail`, `.product-gallery`, `.variant-picker`, `.qty-stepper`, `.product-accordion`, `.size-table`, `.product-reviews` | `client/products/show`, `_variant-picker` | TV2 |
| 24 Xem nhanh | `.quick-view-modal`, `.quick-view` | `quick-view-modal`, `_quick-view` | TV2 |
| 25 Tìm kiếm | `.search-overlay`, `.search-result` | `search-overlay` | TV2 |
| 26 Các khối trang chủ | `.category-mosaic`, `.carousel-progress`, `.lookbook`, `.hotspot`, `.flash-sale`, `.flip-digit`, `.instagram` | `client/home` | TV2 |
| 27 Trang tĩnh | `.about-*`, `.team-grid`, `.size-guide`, `.size-finder`, `.contact`, `.hp-field` (ô bẫy) | `pages/*`, `contact` | TV2 |
| 28 Giảm chuyển động GĐ3 | Tắt hotspot nhấp nháy, số lật, hiệu ứng thẻ khi bật giảm chuyển động | Trang chủ, thẻ sản phẩm | TV2 |
| 29 Giỏ hàng | `.cart-btn`, `.cart-fly` (ảnh bay), `.cart-drawer`, `.cart-line`, `.free-ship`, `.cart-summary`, `.coupon-*` | `cart-drawer`, `cart/*` | TV3 |
| 30 Thanh toán & thành công | `.checkout-steps`, `.payment-option`, `.order-success`, `.vietqr`, `.copy-btn` | `checkout/*` | TV3 |
| 31 Đơn hàng của tôi | `.order-tabs`, `.order-card`, `.order-timeline`, `.cancel-form` | `account/orders/*` | TV3 |
| 32 Đánh giá | `.review-form`, `.star-input` (chọn sao bằng radio) | `_review-form` | TV3 |
| 33 Yêu thích | `.wishlist` | `wishlist/index` | TV3 |
| 34 Giảm chuyển động GĐ4 | Tắt hiệu ứng nảy icon giỏ, dòng vừa thêm, biểu tượng đặt hàng thành công, timeline; bỏ chuyển tiếp của thanh miễn phí giao hàng, thẻ yêu thích, sao đánh giá (ảnh bay vào giỏ do `cart.js` tự bỏ qua) | Giỏ hàng, đơn hàng, yêu thích, đánh giá | TV3 |
| 35 Rà soát điện thoại | Sửa tràn ngang trên màn hình hẹp (`minmax(0, 1fr)`), vùng bấm tối thiểu 44px trên màn hình cảm ứng (`@media (pointer: coarse)`) | Nhiều trang | TV2 (GĐ6) |
| 19 Giảm chuyển động | Đặt **cuối file** để ghi đè mọi mục phía trên: khi người dùng bật "Giảm chuyển động" của hệ điều hành thì tắt chữ chạy, Ken Burns, chuyển trang | Toàn trang | TV2 |

### `public/css/admin.css`

- **Vai trò:** giao diện quản trị: gọn, rõ, ít chuyển động; dùng lại token, nút, form, badge của `app.css` (layout quản trị nạp `app.css` trước).
- **Được nạp bởi:** `layouts/admin`, `admin/orders/print`.
- **TV:** TV4.

| Phần | Khối class chính | Dùng ở |
|---|---|---|
| Sidebar | `.admin-sidebar`, `.admin-nav` | `admin/partials/sidebar` |
| Khung nội dung | `.admin-main`, `.admin-topbar`, `.admin-content`, `.admin-card` | `layouts/admin`, mọi trang |
| Bảng, thẻ thống kê dùng ở GĐ5 | `.admin-table`, `.stat-card` | Mọi trang danh sách, Tổng quan |
| Thẻ, chữ phụ, mã | `.admin-form`, `.admin-muted`, `.admin-code` | Nhiều trang |
| Trang Tổng quan | `.stat-grid`, `.dashboard-charts`, `.chart-card`, `.rank-list` | `dashboard`, `users/show` |
| Bảng dữ liệu | `.admin-thumb`, `.admin-actions`, `.admin-icon-btn`, `.admin-toggles`, `.admin-pagination` | Các trang danh sách |
| Thanh lọc và tab | `.admin-toolbar`, `.admin-tabs` | Đơn hàng, sản phẩm, khách, đánh giá, liên hệ |
| Form thêm, sửa | `.admin-switch`, `.variant-table`, `.image-manager`, `.upload-preview` | `products/_form`, `categories/_form`, `coupons/_form` |
| Đơn hàng, khách, liên hệ | `.order-admin`, `.status-actions`, `.contact-message` | `orders/show`, `users/show`, `contacts/show` |
| Hóa đơn in | `.invoice`, `.invoice-toolbar`, `.no-print`, khối `@media print` khổ A4 | `orders/print` |
| Rà soát điện thoại (GĐ6) | Sửa lưới đơn hàng, bảng, thanh lọc trên màn hình hẹp | Nhiều trang |

---

<a id="fe-js"></a>
## 9. JavaScript: `public/js/`

JavaScript thuần, không jQuery, không bước build. Các file chia sẻ hàm qua **một** đối tượng toàn cục `window.Bloomie`. Mỗi file tự tìm phần tử có thuộc tính `data-*` của mình, không thấy thì bỏ qua, nên nạp chung cho mọi trang vẫn không lỗi. JS không có test tự động; đã kiểm thủ công trên Chrome (xem [`docs/06`](06-giai-doan-6-hoan-thien.md)).

| File | Nạp ở | Định nghĩa | Dùng của file khác | TV |
|---|---|---|---|---|
| [`app.js`](#fe-app-js) | Hai layout | `Bloomie.toast`, `errorMessage`, `fetchJson`, `setLoading`, `setCartCount`, `confirm` | | TV1 |
| [`motion.js`](#fe-motion-js) | `layouts/app` | `Bloomie.motion`, `Bloomie.lenis` | | TV2 |
| [`product.js`](#fe-product-js) | `layouts/app` | `Bloomie.setWishlistState`, `initPickers` | `cart.add`, `wishlist.toggle`, `fetchJson`, `toast`, `setLoading` | TV2 |
| [`search.js`](#fe-search-js) | `layouts/app` | | `fetchJson`, `lenis` | TV2 |
| [`cart.js`](#fe-cart-js) | `layouts/app` | `Bloomie.cart.add`, `cart.open` | `fetchJson`, `setCartCount`, `toast`, `setLoading` | TV3 |
| [`wishlist.js`](#fe-wishlist-js) | `layouts/app` | `Bloomie.wishlist.toggle` | `fetchJson`, `setWishlistState`, `toast` | TV3 |
| [`home.js`](#fe-home-js) | `client/home` qua `@push('scripts')` | | Swiper, GSAP | TV2 |
| [`filters.js`](#fe-filters-js) | `client/products/index` qua `@push('scripts')` | | `fetchJson`, `motion`, `lenis`, `toast` | TV2 |
| [`admin.js`](#fe-admin-js) | `layouts/admin` | | Chart.js, `toast` | TV4 |

<a id="fe-app-js"></a>
### `app.js`

- **Vai trò:** lõi JS dùng chung cho cả trang khách lẫn trang quản trị; nạp **trước** mọi file khác để tạo `window.Bloomie`.
- **Hàm chính:**
  - `Bloomie.fetchJson(url, {method, data, params, signal})`: gọi API, luôn gửi `X-CSRF-TOKEN` (đọc từ thẻ `csrf-token`), `Accept: application/json`; lỗi thì ném `Error` có câu tiếng Việt từ `Bloomie.errorMessage()` (422 lấy lỗi đầu tiên; ưu tiên câu tiếng Việt server gửi, thay câu mặc định tiếng Anh). `signal` cho phép hủy request cũ (TV2 thêm ở GĐ3).
  - `Bloomie.toast(message, type)`: thông báo góc dưới, tự tắt sau 3 giây. `Bloomie.confirm({title, message, confirmText})`: hộp xác nhận kiểu Bootstrap, trả `Promise<boolean>`. `Bloomie.setLoading(button)`, `Bloomie.setCartCount(n)`.
  - Tự động khi tải trang: đọc `#flash-messages` hiện toast; form có `data-confirm` hỏi lại trước khi gửi; form POST bấm lần 2 khi đang gửi bị bỏ qua (`data-submitting`), mở khóa lại khi quay lại trang bằng nút Back (`pageshow`); nút `data-toggle-password`; nút đóng `data-dismiss-alert`; form bản tin `data-newsletter-form` chỉ kiểm định dạng email và cảm ơn, chưa lưu vào CSDL.
- **Được nạp bởi:** `layouts/app`, `layouts/admin`.
- **Dữ liệu:** `#flash-messages` (từ `partials/toasts`), `data-confirm`, `data-confirm-title`, `data-confirm-button`, `data-cart-count`.
- **Luồng:** 0, [19](09-doc-hieu-luong-hoat-dong.md#luong-19) và mọi luồng có gọi API.
- **TV:** TV1; TV2 thêm tham số `signal`.

<a id="fe-motion-js"></a>
### `motion.js`

- **Vai trò:** chuyển động toàn trang khách.
- **Hàm chính:** `initHeader()` (đổi nền khi cuộn, cuộn xuống ẩn, cuộn lên hiện), `initMegaMenu()` (rê chuột hoặc Tab), `initLenis()` (cuộn mượt, đồng bộ ScrollTrigger; `Bloomie.lenis` để file khác gọi `scrollTo`), `initReveal()` (`[data-reveal]`, `="fade"`, `="image"`), `initStagger()` (`[data-reveal-stagger]` các con hiện lần lượt), `initSplitText()` (`[data-split]` chữ hiện từng dòng), `initParallax()`, `afterPreloader()` (chờ sự kiện `bloomie:preloader-done`). `Bloomie.motion.refresh()`, `revealStagger()` cho nội dung mới chèn bằng AJAX.
- **Quy tắc an toàn:** không tải được GSAP thì gỡ class `js-motion` để mọi nội dung hiện; bật "Giảm chuyển động" thì tắt Lenis, parallax, chữ trượt, chỉ giữ mờ dần nhẹ.
- **Được nạp bởi:** `layouts/app` (sau GSAP, Lenis trong `vendor-scripts`).
- **Luồng:** [1](09-doc-hieu-luong-hoat-dong.md#luong-1) và mọi trang khách.
- **TV:** TV2.

<a id="fe-product-js"></a>
### `product.js`

- **Vai trò:** mọi tương tác với sản phẩm: chọn biến thể, thêm vào giỏ, trái tim, xem nhanh, ảnh chi tiết.
- **Hàm chính:** `initPicker()` đọc `data-variants` (JSON) của `_variant-picker`, khóa size hết hàng theo màu đang chọn, hiện "Chỉ còn N sản phẩm", giới hạn số lượng theo tồn kho và tối đa 10 (số **viết cứng**, trùng `shop.max_quantity_per_item`); `findVariant()`, `update()`. Click `[data-add-to-cart]`: lấy id biến thể, chưa chọn size thì nhắc, có thì gọi `Bloomie.cart.add()`. Click `[data-wishlist-toggle]`: gọi `Bloomie.wishlist.toggle()`. Click `[data-quick-view]`: `fetchJson` lấy HTML, đặt vào modal, `Bloomie.initPickers()` gắn lại bộ chọn. Phóng to ảnh theo vị trí chuột (`data-zoom`), chấm chỉ vị trí ảnh khi vuốt trên điện thoại.
- **Định nghĩa:** `Bloomie.setWishlistState(productId, isActive)` đổi **mọi** trái tim của một sản phẩm trên trang; `Bloomie.initPickers(scope)`.
- **Được nạp bởi:** `layouts/app`. Hợp đồng với TV3: nếu `cart.js`, `wishlist.js` chưa có thì nút chỉ hiện toast báo đang hoàn thiện.
- **Luồng:** [4](09-doc-hieu-luong-hoat-dong.md#luong-4), [5](09-doc-hieu-luong-hoat-dong.md#luong-5), [9](09-doc-hieu-luong-hoat-dong.md#luong-9).
- **TV:** TV2.

<a id="fe-search-js"></a>
### `search.js`

- **Vai trò:** ô tìm kiếm toàn màn hình có gợi ý.
- **Hàm chính:** `open()`, `close()` (nút X, phím Esc); `search()` chờ khách **ngừng gõ 300ms** (debounce), dưới 2 ký tự không gọi API, gọi `fetchJson(data-suggest-url, {params: {q}})`; `renderSkeleton()`, `renderMessage()`, `renderResults()` dựng kết quả bằng `createElement` và `textContent` (không ghép chuỗi HTML từ dữ liệu, chống XSS).
- **Được nạp bởi:** `layouts/app`. **Gọi tới:** API `api.search.suggest`.
- **Dữ liệu:** `data-search-open` (header), `data-search-overlay`, `data-search-input`, `data-search-results`, `data-search-popular`.
- **Luồng:** [3](09-doc-hieu-luong-hoat-dong.md#luong-3).
- **TV:** TV2.

<a id="fe-cart-js"></a>
### `cart.js`

- **Vai trò:** giỏ hàng AJAX: drawer, sửa số lượng, xóa, mã giảm giá, hiệu ứng bay vào giỏ. Server trả `{message, count, total, html}`; JS **không tự tính tiền**, chỉ thay HTML.
- **Hàm chính:**
  - `readRoutes()` đọc `#bloomie-routes`; `enqueue()` hàng đợi Promise để các thao tác gửi **lần lượt**; `callApi()` gọi `fetchJson` kèm `?view=` đúng nơi đang hiển thị (`viewOf()` đọc `data-cart-view`).
  - `applyPayload()` › `render()` thay HTML vào khung `data-cart-content`, giữ vị trí focus bàn phím (`describeFocus()`, `restoreFocus()`), `animateFreeShipping()`, `updateCount()`, đánh dấu khung giỏ khác là cũ, `announce()` đọc thông báo cho trình đọc màn hình.
  - `Bloomie.cart.add({variantId, quantity, image})`: POST, rồi `flyToCart()` (ảnh bay theo đường cong bằng GSAP) song song `closeOpenModal()`, `bumpCartIcon()`, mở drawer. `Bloomie.cart.open()`.
  - `loadDrawer()` khi drawer mở (`show.bs.offcanvas`), chỉ tải khi chưa có hoặc đã cũ; `scheduleQuantity()` gom các lần bấm `+`, `−` rồi gửi PATCH sau 0,45 giây; `removeLine()` gửi DELETE; `refresh()` lấy lại số đúng khi lỗi; `showError()`; form mã giảm giá gửi POST, bỏ mã gửi DELETE; `copyText()` cho nút `data-copy`.
- **Được nạp bởi:** `layouts/app`. **Gọi tới:** API `api.cart.show` và `api.cart.store` (cùng URL `/api/gio-hang`, GET và POST), `api.cart.update` và `api.cart.destroy` (cùng URL `/api/gio-hang/{id}`, PATCH và DELETE), `api.coupon.apply` và `api.coupon.remove` (cùng URL `/api/ma-giam-gia`).
- **Dữ liệu:** `data-cart-drawer`, `data-cart-content`, `data-cart-view`, `data-cart-open`, `data-cart-line`, `data-cart-step`, `data-cart-qty`, `data-cart-remove`, `data-free-ship-progress`, `data-coupon-form`, `data-coupon-error`, `data-coupon-remove`, `data-copy`.
- **Luồng:** [5](09-doc-hieu-luong-hoat-dong.md#luong-5), [6](09-doc-hieu-luong-hoat-dong.md#luong-6), [7](09-doc-hieu-luong-hoat-dong.md#luong-7).
- **TV:** TV3.

<a id="fe-wishlist-js"></a>
### `wishlist.js`

- **Vai trò:** bật tắt yêu thích bằng AJAX.
- **Hàm chính:** `Bloomie.wishlist.toggle({productId})`: bỏ qua cú bấm trùng khi đang chờ; POST tới `routes.wishlistToggle`; thành công thì `Bloomie.setWishlistState()` và toast; lỗi 401 thì toast rồi chuyển tới `routes.login?redirect=<trang hiện tại>`. `removeFromWishlistPage()`: ở trang `/yeu-thich`, thẻ mờ dần rồi biến mất, đếm lại tổng, hết sản phẩm thì tải lại trang.
- **Được nạp bởi:** `layouts/app`. **Gọi tới:** API `api.wishlist.toggle`.
- **Dữ liệu:** `data-wishlist-page`, `data-wishlist-total`.
- **Luồng:** [9](09-doc-hieu-luong-hoat-dong.md#luong-9).
- **TV:** TV3.

<a id="fe-home-js"></a>
### `home.js`

- **Vai trò:** hiệu ứng riêng của trang chủ; nạp sau Swiper.
- **Hàm chính:** `initHero()` (3 ảnh chuyển mờ, thanh tiến trình theo thời gian), `initProductCarousels()` (kéo ngang, thanh tiến trình thay chấm tròn), `initLookbook()` (ScrollTrigger ghim section, cuộn dọc thành chạy ngang, chỉ màn hình lớn và không bật giảm chuyển động), `initHotspots()` (bấm chấm mở thẻ sản phẩm), `initCountdowns()` (đồng hồ flash sale, mỗi chữ số lật khi đổi).
- **Được nạp bởi:** `client/home` qua `@push('scripts')`.
- **Dữ liệu:** `data-hero-swiper`, `data-product-carousel`, `data-lookbook`, `data-hotspot`, `data-countdown`.
- **Luồng:** [1](09-doc-hieu-luong-hoat-dong.md#luong-1).
- **TV:** TV2.

<a id="fe-filters-js"></a>
### `filters.js`

- **Vai trò:** lọc sản phẩm bằng AJAX ở trang danh sách.
- **Hàm chính:** `paramsFromForm()` dựng tham số từ form; `load()` hủy request cũ bằng `AbortController`, hiện khung xương (`showSkeleton()`), gọi API lọc lấy `{html, total, title}`, thay lưới, `history.pushState()` cập nhật URL; `syncFormFromParams()` khi bấm Back, Forward (`popstate`); `reloadFromForm()`; `storedColumns()`, `applyGridColumns()` nhớ số cột lưới trong `localStorage`. Đổi danh mục thì chuyển hẳn sang trang danh mục; bấm link phân trang hoặc chip thì chặn link và gọi `load()`.
- **Được nạp bởi:** `client/products/index` qua `@push('scripts')`. **Gọi tới:** API `api.products.filter` (đọc từ `data-api-url`).
- **Dữ liệu:** `data-filter-form`, `data-api-url`, `data-page-url`, `data-filter-control`, `data-product-results`, `data-listing-total`, `data-grid-cols`, `data-filter-pagination`.
- **Luồng:** [2](09-doc-hieu-luong-hoat-dong.md#luong-2).
- **TV:** TV2.

<a id="fe-admin-js"></a>
### `admin.js`

- **Vai trò:** JS của trang quản trị.
- **Hàm chính:** đếm số tăng dần (`data-count-up`, `formatCurrency()`); đọc `#dashboardCharts` rồi `new Chart()` cho biểu đồ đường và biểu đồ tròn khuyết với màu lấy từ biến CSS (`token()`); `data-auto-submit` gọi `form.requestSubmit()`; form sản phẩm: thêm dòng biến thể từ `data-variant-template` thay `__INDEX__`, xóa dòng (giữ tối thiểu 1 dòng), đổi thứ tự ảnh `data-image-move`, xem trước ảnh bằng `URL.createObjectURL()`; form danh mục xem trước ảnh; form mã giảm giá ẩn ô chỉ dành cho loại phần trăm (`data-coupon-type`, `data-percent-only`).
- **Được nạp bởi:** `layouts/admin`, đặt sau `@stack('scripts')` để Chart.js chạy trước.
- **Luồng:** [14](09-doc-hieu-luong-hoat-dong.md#luong-14), [15](09-doc-hieu-luong-hoat-dong.md#luong-15), [16](09-doc-hieu-luong-hoat-dong.md#luong-16).
- **TV:** TV4.

---

<a id="fe-public"></a>
## 10. File khác trong `public/`

`public/` là thư mục gốc của website: Apache chỉ cho trình duyệt truy cập file trong thư mục này.

| File | Vai trò | Ai làm |
|---|---|---|
| `public/index.php` | Cửa vào duy nhất của mọi yêu cầu: nạp `vendor/autoload.php`, tạo ứng dụng từ `bootstrap/app.php`, xử lý request | Mặc định |
| `public/.htaccess` | Cấu hình Apache: mọi đường dẫn không phải file, thư mục có thật đều chuyển vào `index.php`; bỏ dấu `/` cuối URL | Mặc định |
| `public/robots.txt` | Cho phép công cụ tìm kiếm đọc mọi trang | Mặc định |
| `public/favicon.svg` | Biểu tượng tab: chữ B nghiêng trên nền hồng | TV2 |
| `public/favicon.ico` | File rỗng mặc định của Laravel, giữ làm dự phòng cho trình duyệt cũ | Mặc định |
| `public/images/placeholder.svg` | Ảnh thay thế khi sản phẩm, danh mục chưa có ảnh (helper `image_url()`) | TV1 |
| `public/images/seed/.gitkeep` | Giữ thư mục chứa ảnh mẫu thật; nhóm đặt ảnh vào đây thì `SeedImage` dùng thay cho ảnh picsum | TV1 |
| `public/storage` | Liên kết tới `storage/app/public` (ảnh quản trị viên tải lên), tạo bằng `php artisan storage:link`; mỗi máy tự tạo nên không đưa lên Git | Lệnh artisan |
| `public/css/*`, `public/js/*` | Xem [mục 8](#fe-css), [mục 9](#fe-js) | |
