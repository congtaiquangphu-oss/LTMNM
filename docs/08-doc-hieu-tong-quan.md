# Đọc hiểu mã nguồn Bloomie · Phần 1: Tổng quan

> Bộ tài liệu đọc hiểu gồm 4 phần, đọc theo thứ tự:
>
> | Phần | File | Trả lời câu hỏi |
> |---|---|---|
> | 1 | `08-doc-hieu-tong-quan.md` (file này) | Website gồm những tầng nào, một yêu cầu đi qua những đâu, thư mục nào chứa gì |
> | 2 | [`09-doc-hieu-luong-hoat-dong.md`](09-doc-hieu-luong-hoat-dong.md) | Mỗi chức năng chạy qua những file, hàm nào, theo thứ tự nào |
> | 3 | [`10-doc-hieu-file-backend.md`](10-doc-hieu-file-backend.md) | Từng file phía server làm gì, ai gọi nó, nó gọi ai |
> | 4 | [`11-doc-hieu-file-giao-dien.md`](11-doc-hieu-file-giao-dien.md) | Từng file giao diện (Blade, CSS, JS) làm gì, nối với nhau thế nào |
>
> Tài liệu viết theo mã nguồn ngày 15/10/2026 và **không ghi số dòng**, vì số dòng thay đổi mỗi lần sửa code.
> Tìm nhanh trong VS Code: `Ctrl+P` gõ tên file để mở, `Ctrl+Shift+F` tìm một tên hàm trong cả dự án, `Ctrl+Shift+O` liệt kê các hàm trong file đang mở.

## 1. Website gồm những gì

Bloomie là **một** ứng dụng Laravel phục vụ cả hai phía, dùng chung một CSDL MySQL:

| Phần | Địa chỉ | Ai dùng | Ví dụ chức năng |
|---|---|---|---|
| Website khách hàng | `/`, `/san-pham`, `/gio-hang`, `/thanh-toan`, `/tai-khoan`... | Khách vãng lai, khách đã đăng nhập | Xem, lọc, tìm sản phẩm; giỏ hàng; đặt hàng; đơn của tôi; yêu thích; đánh giá |
| Trang quản trị | `/admin/...` | Tài khoản có `role = admin` | Thống kê, quản lý danh mục, sản phẩm, đơn hàng, khách, mã giảm giá, đánh giá, liên hệ |
| API nội bộ | `/api/...` | JavaScript của chính website | Lọc sản phẩm, gợi ý tìm kiếm, giỏ hàng, mã giảm giá, yêu thích, xem nhanh |

| Thành phần | Công nghệ | Nằm ở đâu |
|---|---|---|
| Server | PHP 8.3, Laravel 13 | `app/`, `routes/`, `bootstrap/`, `config/` |
| CSDL | MySQL (Laragon), tạo bằng migration, dữ liệu mẫu bằng seeder | `database/` |
| Giao diện | Blade + Bootstrap 5.3.8 (CDN) + CSS tự viết | `resources/views/`, `public/css/` |
| Tương tác | JavaScript thuần, gọi API bằng `fetch` | `public/js/` |
| Hiệu ứng | GSAP 3.13 (ScrollTrigger, SplitText), Lenis, Swiper, View Transitions của CSS | CDN + `public/js/motion.js`, `home.js` |
| Biểu đồ | Chart.js 4.5.1, chỉ trang quản trị | CDN + `public/js/admin.js` |

Không có bước build: không npm, không Vite. File CSS, JS trong `public/` được trình duyệt tải thẳng, kèm `?v=<thời điểm sửa file>` để trình duyệt không dùng bản cũ trong cache (hàm `versioned_asset()` trong `app/helpers.php`).

## 2. Kiến trúc nhiều tầng

```mermaid
flowchart TB
    B[Trình duyệt] -->|HTTP| A[Apache + public/.htaccess]
    A --> I[public/index.php]
    I --> BA[bootstrap/app.php<br/>đăng ký route, middleware, xử lý lỗi]
    BA --> MW[Middleware<br/>session, CSRF, khóa tài khoản, auth, admin]
    MW --> R[routes/web.php<br/>URL ứng với Controller nào]
    R --> FR[Form Request<br/>kiểm tra dữ liệu gửi lên]
    FR --> C[Controller<br/>nhận yêu cầu, gọi Service]
    C --> S[Service<br/>nghiệp vụ: giỏ hàng, đặt hàng, thống kê...]
    S --> M[Model Eloquent]
    M --> DB[(MySQL)]
    C --> V[View Blade<br/>layout + partial + component]
    V -->|HTML| B
    C -->|JSON cho fetch| B
```

| Tầng | Thư mục | Nhiệm vụ | Ví dụ trong dự án |
|---|---|---|---|
| Route | `routes/web.php` | Ánh xạ URL và phương thức HTTP tới hàm của Controller, gắn middleware | `GET /san-pham/{product:slug}` gọi `Client\ProductController::show` |
| Middleware | `app/Http/Middleware`, `bootstrap/app.php` | Chặn hoặc chuẩn bị yêu cầu trước khi tới Controller | `admin` chặn khách vào `/admin`; `EnsureUserIsActive` đăng xuất tài khoản bị khóa |
| Form Request | `app/Http/Requests` | Kiểm tra, chuẩn hóa dữ liệu; sai thì trả lỗi tiếng Việt, không chạy tới Controller | `CheckoutRequest` bắt buộc tên, số điện thoại, địa chỉ, phương thức thanh toán |
| Controller | `app/Http/Controllers` | Mỏng: nhận yêu cầu, gọi Service, trả view hoặc JSON | `CheckoutController::store` gọi `OrderService::place()` |
| Service | `app/Services` | Toàn bộ nghiệp vụ, dùng lại được ở nhiều nơi, dễ test | `CartService` dùng ở trang giỏ, drawer, thanh toán, header |
| Model, Enum, Policy | `app/Models`, `app/Enums`, `app/Policies` | Bảng CSDL và quan hệ; giá trị cố định như trạng thái đơn; quyền trên từng bản ghi | `Order`, `OrderStatus`, `OrderPolicy` |
| View | `resources/views` | Dựng HTML từ dữ liệu Controller truyền vào | `client/products/show.blade.php` |
| CSS, JS | `public/css`, `public/js` | Trình bày, hiệu ứng, tương tác không tải lại trang | `cart.js` thêm vào giỏ bằng `fetch` |

VÌ SAO tách tầng như vậy: mỗi tầng một việc. Logic giỏ hàng nằm một chỗ (`CartService`) nên header, trang giỏ, drawer, thanh toán dùng chung mà không chép code. Mỗi thành viên làm trọn một mảng theo chiều dọc, từ route tới view.

## 3. Luồng 0: một yêu cầu đi từ trình duyệt tới CSDL rồi quay về

Ví dụ: khách mở `http://websitethoitrang.test:8080/san-pham/dam-lua-hai-day-dang-suong`.

### 3.1 Phía server

| Bước | File, hàm | Việc xảy ra |
|---|---|---|
| 1 | `public/.htaccess` | Apache chuyển mọi đường dẫn không phải file thật (không phải ảnh, CSS, JS) vào `public/index.php` |
| 2 | `public/index.php` | Nạp `vendor/autoload.php` của Composer (nạp luôn `app/helpers.php` nhờ khai báo `autoload.files` trong `composer.json`), tạo ứng dụng từ `bootstrap/app.php` |
| 3 | `bootstrap/app.php` | Khai báo file route; đặt tên ngắn `admin`, `active` cho middleware; gắn `EnsureUserIsActive` vào nhóm `web`; chỉ chỗ chuyển hướng khi chưa hoặc đã đăng nhập; cho các đường dẫn `/api/*` nhận lỗi dạng JSON |
| 4 | `bootstrap/providers.php` › `AppServiceProvider::boot()` | Bật `preventLazyLoading` (quên `with()` là báo lỗi ngay khi phát triển), phân trang kiểu Bootstrap 5, đăng ký **View Composer**: tự gửi danh mục menu và số trên icon giỏ cho mọi trang khách |
| 5 | Middleware nhóm `web` của Laravel | Giải mã cookie, mở session (lưu file), kiểm CSRF với yêu cầu POST, PUT, PATCH, DELETE; **SubstituteBindings** đổi `{product:slug}` thành model `Product` tìm theo cột `slug` (không có thì 404); rồi chạy `EnsureUserIsActive` |
| 6 | `routes/web.php` | Khớp `products.show` với `Client\ProductController::show`. Route có thể kèm middleware riêng: `auth`, `admin`, `can:view,order`, `throttle:5,1`, `->block()` |
| 7 | Form Request (nếu hàm có kiểu tham số là Form Request) | Chạy `prepareForValidation()`, `authorize()`, `rules()`. Sai thì: yêu cầu thường được chuyển về trang trước kèm lỗi và dữ liệu cũ; yêu cầu `fetch` nhận JSON 422 |
| 8 | `Client\ProductController::show` | Từ chối sản phẩm đã ẩn (404); nạp sẵn quan hệ bằng `load()`; gọi `ProductCatalogService` lấy điểm đánh giá, sản phẩm liên quan, đã xem gần đây |
| 9 | `ProductCatalogService` › Model › MySQL | Eloquent sinh câu SQL có tham số (chống SQL injection), trả về đối tượng PHP |
| 10 | `view('client.products.show', [...])` | Blade dựng trang: `@extends('layouts.app')` lấy khung chung, `@include` các partial, `<x-product-card>` là component; View Composer chèn `$menuCategories`, `$cartCount` |
| 11 | Laravel | Lưu session, đặt cookie, gửi HTML về trình duyệt |

### 3.2 Phía trình duyệt

| Bước | File | Việc xảy ra |
|---|---|---|
| 1 | `layouts/app.blade.php`, phần `<head>` | Trình duyệt đọc: thẻ `csrf-token`; khối JSON `#bloomie-routes` chứa sẵn địa chỉ các API; `<title>`, `meta description`, Open Graph cho SEO |
| 2 | `partials/motion-boot.blade.php` | Script nhỏ chạy **ngay**: thêm class `js-motion` vào `<html>` để CSS ẩn sẵn phần tử sẽ "hiện dần"; quyết định có chạy preloader không (lần đầu mỗi phiên, không chạy nếu người dùng bật giảm chuyển động). Kèm `view-transition-guard` bắt lỗi vô hại của hiệu ứng chuyển trang |
| 3 | `partials/vendor-styles`, `css/app.css` | Tải CSS: Bootstrap và Bootstrap Icons từ CDN, rồi `app.css` của dự án |
| 4 | `partials/vendor-scripts`, các `<script defer>` | Các file JS tải song song nhưng **chạy theo đúng thứ tự** sau khi HTML đọc xong: thư viện CDN (Bootstrap, GSAP, ScrollTrigger, SplitText, Lenis) › `app.js` › `motion.js` › `product.js` › `search.js` › `cart.js` › `wishlist.js` › script riêng của trang qua `@stack('scripts')` (`home.js`, `filters.js`; trang quản trị thêm Chart.js và `admin.js`) |
| 5 | `app.js` | Tạo đối tượng chung `window.Bloomie`: `fetchJson`, `toast`, `confirm`, `setLoading`, `setCartCount`, `errorMessage`. Đọc `#flash-messages` (do `partials/toasts` in ra từ session) để hiện toast; hỏi lại với form có `data-confirm`; chặn gửi form 2 lần |
| 6 | `motion.js`, `product.js`, `search.js`, `cart.js`, `wishlist.js` | Mỗi file tìm phần tử có thuộc tính `data-*` của mình rồi gắn sự kiện; không thấy thì bỏ qua, nên một file JS dùng được cho mọi trang |
| 7 | Khi khách thao tác | JS gọi `Bloomie.fetchJson(url)`, luôn kèm header `X-CSRF-TOKEN`, tới route `/api/...`. Server trả JSON, ví dụ `{message, count, total, html}`. JS thay phần HTML, cập nhật số, hiện toast |
| 8 | Khi bấm link sang trang khác | Trình duyệt tải trang mới như bình thường; CSS View Transitions tạo hiệu ứng mờ chuyển trang |

VÌ SAO JS bám vào thuộc tính `data-*` thay vì class CSS: đổi giao diện (class) không làm hỏng chức năng (JS), và chỉ cần nhìn HTML là biết phần tử nào có JS gắn vào. Ví dụ nút có `data-add-to-cart` là nút thêm vào giỏ.

## 4. Bản đồ thư mục

```text
WebsiteThoiTrang/
├── app/
│   ├── Enums/                 Giá trị cố định: trạng thái đơn, phương thức thanh toán, loại mã giảm giá, vai trò   › phần 3
│   ├── Http/
│   │   ├── Controllers/Auth/      Đăng nhập, đăng ký                                                             › phần 3
│   │   ├── Controllers/Client/    11 controller trang khách và API                                              › phần 3
│   │   ├── Controllers/Admin/     8 controller trang quản trị                                                   › phần 3
│   │   ├── Middleware/            Chặn người không phải admin, đăng xuất tài khoản bị khóa                       › phần 3
│   │   ├── Requests/              16 Form Request kiểm tra dữ liệu                                              › phần 3
│   │   └── Resources/             Định dạng JSON gợi ý tìm kiếm                                                 › phần 3
│   ├── Models/                10 model + trait tự sinh slug                                                     › phần 3
│   ├── Policies/              Quyền trên đơn hàng, đánh giá                                                     › phần 3
│   ├── Providers/             AppServiceProvider: cài đặt chung, View Composer                                  › phần 3
│   ├── Services/              8 service chứa nghiệp vụ                                                          › phần 3
│   └── helpers.php            format_vnd(), image_url(), versioned_asset()...                                   › phần 3
├── bootstrap/                 Khởi động ứng dụng, đăng ký middleware và xử lý lỗi                               › phần 3
├── config/                    Cấu hình; riêng của dự án là shop.php, home.php                                   › phần 3
├── database/                  migrations (tạo bảng), factories (dữ liệu giả cho test), seeders (dữ liệu mẫu)   › phần 3
├── lang/                      Câu thông báo tiếng Việt                                                          › phần 3
├── public/                    Thư mục web gốc: index.php, css/, js/, ảnh, favicon                               › phần 4
├── resources/views/           Toàn bộ giao diện Blade                                                           › phần 4
├── routes/                    web.php: 74 route; console.php: lệnh artisan mẫu                                  › phần 3
├── storage/                   File sinh ra khi chạy: session, log, view đã biên dịch, ảnh tải lên              (không sửa tay)
├── tests/                     242 test PHPUnit (Feature, Unit)                                                  › phần 3
├── vendor/                    Thư viện Composer cài về                                                          (không sửa tay)
└── docs/                      Tài liệu từng giai đoạn, bộ đọc hiểu này, ảnh chụp màn hình
```

## 5. Quy ước trong code

| Quy ước | Ví dụ | VÌ SAO |
|---|---|---|
| URL tiếng Việt không dấu, tên route tiếng Anh | URL `/tai-khoan/don-hang`, tên `account.orders.index` | URL đẹp cho khách và tốt cho SEO; trong code luôn gọi `route('ten.route')` nên đổi URL không phải sửa view |
| Tên view theo đường dẫn, phân cách bằng dấu chấm | `client.products.show` là file `resources/views/client/products/show.blade.php` | Laravel tự tìm file theo tên |
| File Blade bắt đầu bằng `_` là mảnh ghép, được `@include` vào trang khác | `_form`, `_content`, `_items` | Nhìn tên biết ngay không phải một trang hoàn chỉnh |
| Component dùng dạng thẻ `<x-ten>` | `<x-product-card>` là `components/product-card.blade.php` | Một bản mẫu dùng ở nhiều trang |
| Controller mỏng, nghiệp vụ ở Service | `CheckoutController::store` chỉ gọi `OrderService::place()` | Dùng lại, test riêng được |
| Mọi form có Form Request riêng | `CheckoutRequest`, `ProductRequest` | Gom luật kiểm tra một chỗ, thông báo lỗi tiếng Việt |
| Cột trạng thái không nằm trong `$fillable` | `orders.status`, `users.role` gán trực tiếp | Chặn mass assignment: người dùng không tự đổi được vai trò hay trạng thái |
| Tiền lưu số nguyên đồng, chỉ định dạng khi hiển thị | `350000` hiển thị `350.000₫` qua `format_vnd()` | Cộng trừ chính xác, sắp xếp được |
| JS bám `data-*` | `data-add-to-cart`, `data-cart-drawer` | Xem mục 3.2 |
| CSS dùng design token và tên kiểu BEM | `--rose-deep`; `.product-card__name`, `.btn-bloom--outline` | Đổi màu một chỗ; tên class nói rõ thuộc khối nào |
| Chú thích đầu file ghi thành viên và giai đoạn | `· [TV3]`, `· GĐ4 · TV3` | Bằng chứng phân công khi vấn đáp |

## 6. Cách đọc một mục file ở phần 3 và phần 4

| Trường | Ý nghĩa |
|---|---|
| **Vai trò** | File này để làm gì, nằm ở tầng nào |
| **Hàm chính** | Các hàm public hoặc phần chính của file, mỗi hàm một dòng |
| **Được gọi bởi** | File nào dùng tới file này: route, controller, view, JS... Lấy bằng cách phân tích mã nguồn, không đoán |
| **Gọi tới** | File này dùng những class, view, route, cấu hình nào của dự án |
| **Dữ liệu** | Với view: các biến nhận vào; với config: các khóa; với JS: các thuộc tính `data-*` bám vào |
| **Test** | Test nào chứng minh file này chạy đúng |
| **Luồng** | Xuất hiện trong luồng nào của phần 2 |
| **TV** | Thành viên phụ trách. File nhiều người sửa ghi "chính + bổ sung" |

## 7. Chỉ mục theo thành viên

Mỗi người đọc kỹ phần của mình trước khi vấn đáp; câu hỏi dự kiến ở [`07-cau-hoi-van-dap.md`](07-cau-hoi-van-dap.md).

| Thành viên | Đọc trong phần 2 (luồng) | Đọc trong phần 3, 4 (file) |
|---|---|---|
| **TV1** Nền tảng, bảo mật | Luồng 0, 12, 13, 18, 19, 20, 21 | [Route](10-doc-hieu-file-backend.md#be-routes), [bootstrap](10-doc-hieu-file-backend.md#be-bootstrap), [middleware](10-doc-hieu-file-backend.md#be-middleware), [Form Request đăng nhập, đăng ký, tài khoản](10-doc-hieu-file-backend.md#be-requests), [LoginController, RegisterController, AccountController](10-doc-hieu-file-backend.md#be-controllers-auth), [model](10-doc-hieu-file-backend.md#be-models), [enum](10-doc-hieu-file-backend.md#be-enums), [OrderPolicy](10-doc-hieu-file-backend.md#be-policies), [AppServiceProvider](10-doc-hieu-file-backend.md#be-provider), [helpers](10-doc-hieu-file-backend.md#be-helpers), [database](10-doc-hieu-file-backend.md#be-database), [lang](10-doc-hieu-file-backend.md#be-lang), [tests](10-doc-hieu-file-backend.md#be-tests), [layout gốc, trang lỗi, component input, alert](11-doc-hieu-file-giao-dien.md#fe-layouts), [`app.js`](11-doc-hieu-file-giao-dien.md#fe-app-js) |
| **TV2** Giao diện, trải nghiệm khách | Luồng 1, 2, 3, 4, 11 | [ProductCatalogService](10-doc-hieu-file-backend.md#be-product-catalog-service), [Home, Product, Search, Contact, Page Controller](10-doc-hieu-file-backend.md#be-controllers-client), [`config/home.php`](10-doc-hieu-file-backend.md#be-config), [partials khách](11-doc-hieu-file-giao-dien.md#fe-partials), [component](11-doc-hieu-file-giao-dien.md#fe-components), [trang chủ, danh sách, chi tiết, trang tĩnh](11-doc-hieu-file-giao-dien.md#fe-client), [`app.css`](11-doc-hieu-file-giao-dien.md#fe-css), [`motion.js`, `home.js`, `filters.js`, `product.js`, `search.js`](11-doc-hieu-file-giao-dien.md#fe-js) |
| **TV3** Mua hàng | Luồng 5, 6, 7, 8, 9, 10 | [CartService, CouponService, OrderService, VietQrService](10-doc-hieu-file-backend.md#be-services), [Cart, Checkout, Order, Wishlist, Review Controller](10-doc-hieu-file-backend.md#be-controllers-client), [ReviewPolicy](10-doc-hieu-file-backend.md#be-policies), [giỏ hàng, thanh toán, đơn của tôi, yêu thích](11-doc-hieu-file-giao-dien.md#fe-client), [`cart.js`, `wishlist.js`](11-doc-hieu-file-giao-dien.md#fe-js), `app.css` mục 29 tới 34 |
| **TV4** Quản trị, thống kê | Luồng 14, 15, 16, 17, 18 | [DashboardService, ProductAdminService, ImageUploadService](10-doc-hieu-file-backend.md#be-services), [8 controller quản trị](10-doc-hieu-file-backend.md#be-controllers-admin), [Form Request quản trị](10-doc-hieu-file-backend.md#be-requests), [`layouts/admin` và 26 view quản trị](11-doc-hieu-file-giao-dien.md#fe-admin), [`admin.css`, `admin.js`](11-doc-hieu-file-giao-dien.md#fe-css) |

## 8. Muốn sửa X thì mở file nào

| Muốn | Mở file |
|---|---|
| Đổi tên, slogan, hotline, email, địa chỉ cửa hàng | `.env` (các biến `SHOP_*`), mặc định trong `config/shop.php` |
| Đổi ngưỡng miễn phí giao hàng, phí giao hàng | `.env`: `SHOP_FREE_SHIP_THRESHOLD`, `SHOP_SHIPPING_FEE` |
| Đổi tài khoản ngân hàng nhận chuyển khoản | `.env`: `SHOP_BANK_ID`, `SHOP_BANK_ACCOUNT`, `SHOP_BANK_NAME` |
| Đổi số sản phẩm mỗi trang, số lượng tối đa mỗi món | `config/shop.php`: `per_page`, `max_quantity_per_item` (nhớ sửa luôn số 10 trong `public/js/product.js`) |
| Đổi chữ chạy trên thanh thông báo | `config/shop.php`: `announcements` |
| Đổi ảnh hero, lookbook, ảnh Instagram, từ khóa tìm kiếm phổ biến | `config/home.php`; đặt ảnh thật vào `public/images/...` |
| Đổi bảng size | `config/shop.php`: `size_chart` |
| Đổi màu, phông, khoảng cách chung | `public/css/app.css`, mục 01 Tokens |
| Sửa header, menu, footer | `resources/views/partials/header.blade.php`, `mega-menu`, `mobile-menu`, `footer` |
| Sửa thẻ sản phẩm | `resources/views/components/product-card.blade.php`, CSS mục 21 |
| Sửa trang chủ | `resources/views/client/home.blade.php`, `public/js/home.js`, `ProductCatalogService` |
| Sửa cách lọc, sắp xếp sản phẩm | `ProductCatalogService::paginate()`, `ProductFilterRequest`, `client/products/_filters.blade.php`, `public/js/filters.js` |
| Sửa quy tắc giỏ hàng, phí giao hàng | `app/Services/CartService.php` |
| Sửa điều kiện mã giảm giá | `app/Services/CouponService.php`, `app/Models/Coupon.php` |
| Sửa quy trình đặt hàng, hủy đơn | `app/Services/OrderService.php` |
| Sửa luồng trạng thái đơn | `app/Enums/OrderStatus.php`, hàm `nextStatuses()` |
| Thêm hoặc đổi thông báo lỗi tiếng Việt | `lang/vi/validation.php` (chung), hàm `messages()` của Form Request (riêng) |
| Thêm một trang mới | Route trong `routes/web.php` › hàm Controller › view trong `resources/views` |
| Thêm một cột vào bảng | Tạo migration mới bằng `php artisan make:migration`, thêm vào `$fillable` của model nếu cho phép gán hàng loạt |
| Đổi dữ liệu mẫu | `database/seeders/*.php` rồi chạy `php artisan migrate:fresh --seed` |
| Sửa trang Tổng quan quản trị | `app/Services/DashboardService.php`, `resources/views/admin/dashboard.blade.php`, `public/js/admin.js` |
| Sửa form sản phẩm quản trị | `app/Http/Requests/Admin/ProductRequest.php`, `app/Services/ProductAdminService.php`, `resources/views/admin/products/_form.blade.php` |
| Sửa trang lỗi 404, 403... | `resources/views/errors/` |
| Thêm test | `php artisan make:test --phpunit TenTest`, đặt trong `tests/Feature` theo thư mục tương ứng |
