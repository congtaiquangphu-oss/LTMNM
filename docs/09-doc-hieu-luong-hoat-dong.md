# Đọc hiểu mã nguồn Bloomie · Phần 2: Luồng hoạt động

> Phần này đi theo **từng chức năng**: khách hoặc quản trị bấm gì, yêu cầu chạy qua những file, hàm nào, theo thứ tự nào.
> Đọc [phần 1](08-doc-hieu-tong-quan.md) trước để nắm Luồng 0 (vòng đời chung của một yêu cầu). Muốn biết chi tiết một file
> được nhắc tới, tra ở [phần 3](10-doc-hieu-file-backend.md) (server) hoặc [phần 4](11-doc-hieu-file-giao-dien.md) (giao diện).
>
> Mỗi luồng gồm: mục tiêu, bảng các bước (File · hàm, Làm gì, TV), test chứng minh, câu vấn đáp liên quan trong
> [`07-cau-hoi-van-dap.md`](07-cau-hoi-van-dap.md). Luồng có dấu ★ kèm sơ đồ.

| Nhóm | Luồng |
|---|---|
| Khách hàng | [1. Trang chủ](#luong-1) · [2. Danh sách, danh mục, lọc AJAX ★](#luong-2) · [3. Gợi ý tìm kiếm](#luong-3) · [4. Chi tiết sản phẩm, chọn biến thể, xem nhanh](#luong-4) · [5. Thêm vào giỏ ★](#luong-5) · [6. Sửa giỏ, mã giảm giá](#luong-6) · [7. Thanh toán, đặt hàng, VietQR ★](#luong-7) · [8. Đơn của tôi, hủy đơn](#luong-8) · [9. Yêu thích](#luong-9) · [10. Đánh giá](#luong-10) · [11. Liên hệ, trang tĩnh](#luong-11) |
| Tài khoản | [12. Đăng ký, đăng nhập, đăng xuất ★](#luong-12) · [13. Hồ sơ, đổi mật khẩu](#luong-13) |
| Quản trị | [14. Vào trang quản trị, Tổng quan](#luong-14) · [15. Sản phẩm, biến thể, ảnh ★](#luong-15) · [16. Mẫu CRUD chung](#luong-16) · [17. Đơn hàng: đổi trạng thái, thanh toán, in ★](#luong-17) · [18. Khóa tài khoản ★](#luong-18) |
| Xuyên suốt | [19. Xử lý lỗi và thông báo](#luong-19) · [20. Dữ liệu mẫu](#luong-20) · [21. Kiểm thử](#luong-21) |

---

<a id="luong-1"></a>
## Luồng 1. Trang chủ

**Mục tiêu:** hiện trang chủ 10 khối: thanh thông báo, header, hero, danh mục nổi bật, hàng mới về, lookbook, flash sale, bán chạy, Instagram, footer.

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `routes/web.php` · route `home` | `GET /` gọi `Client\HomeController::index` | TV2 |
| 2 | `HomeController::index` | Lấy nội dung tĩnh từ `config('home.hero_slides')`, `config('home.instagram')`; nội dung động từ `ProductCatalogService`; tính số giây còn lại tới 23:59:59 cho đồng hồ flash sale | TV2 |
| 3 | `ProductCatalogService` · `featuredCategories(5)`, `newArrivals(10)`, `lookbook()`, `flashSale(4)`, `bestSellers(8)` | Mọi truy vấn sản phẩm chỉ lấy `active()` và nạp sẵn ảnh, biến thể (`CARD_RELATIONS`). `bestSellers` dùng scope `withSoldQuantity`: tổng số lượng trong các đơn **hoàn thành**. `lookbook` đổi slug sản phẩm trong `config/home.php` thành model, bỏ chấm trỏ tới sản phẩm đã ẩn | TV2 |
| 4 | `AppServiceProvider` · View Composer `layouts.app` | Mọi trang khách tự có `$menuCategories` (danh mục gốc kèm con) và `$cartCount` (`CartService::count()`, chỉ cộng số trong session, không truy vấn CSDL) | TV1, TV3 |
| 5 | `resources/views/client/home.blade.php` | Dựng 10 khối; mỗi sản phẩm vẽ bằng `<x-product-card>`; `@push('scripts')` nạp Swiper và `home.js` | TV2 |
| 6 | `public/js/home.js` | `initHero` (Swiper chuyển mờ, thanh tiến trình), `initProductCarousels` (kéo ngang), `initLookbook` (GSAP ScrollTrigger ghim section, cuộn dọc thành chạy ngang, chỉ màn hình từ 992px và không bật giảm chuyển động), `initHotspots` (bấm chấm mở thẻ sản phẩm), `initCountdowns` (số lật mỗi giây) | TV2 |
| 7 | `public/js/motion.js` | Header đổi nền khi cuộn, mega menu, cuộn mượt Lenis, hiệu ứng hiện dần, chữ tách dòng | TV2 |

Nút size trong thẻ hotspot của lookbook có `data-add-to-cart`, nên bấm vào là đi tiếp [Luồng 5](#luong-5).

**Test:** `Client/HomeControllerTest` (trang chủ 200, ẩn sản phẩm đã tắt, khối flash sale) · `Services/ProductCatalogServiceTest` (bán chạy, flash sale) · `QueryCountTest` (số câu SQL không tăng theo dữ liệu).
**Vấn đáp:** [câu 7, 8](07-cau-hoi-van-dap.md).

---

<a id="luong-2"></a>
## Luồng 2. Danh sách, danh mục, lọc AJAX ★

**Mục tiêu:** lọc, sắp xếp, phân trang không tải lại trang; URL luôn phản ánh bộ lọc nên F5, gửi link, nút Back đều đúng.

```mermaid
sequenceDiagram
    actor K as Khách
    participant F as filters.js
    participant C as ProductController::filter
    participant R as ProductFilterRequest
    participant S as ProductCatalogService
    participant DB as MySQL
    K->>F: Tick size M, chọn khoảng giá
    F->>F: Hiện khung xương, hủy request cũ (AbortController)
    F->>C: GET /api/san-pham/loc?sizes[]=M&price=300-500
    C->>R: filters(): làm sạch tham số, bỏ giá trị lạ
    C->>S: paginate(filters, category)
    S->>DB: SELECT ... WHERE is_active AND giá thực trả trong khoảng AND có biến thể M còn hàng
    DB-->>S: 12 sản phẩm + tổng
    C-->>F: JSON {html, total, title}
    F->>F: Thay lưới, cập nhật tổng, tiêu đề
    F->>F: history.pushState(/san-pham?sizes[]=M&price=300-500)
```

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `routes/web.php` · `products.index`, `categories.show` | `GET /san-pham` và `GET /danh-muc/{category:slug}` (tìm danh mục theo slug, không có thì 404) | TV2 |
| 2 | `ProductFilterRequest::filters()` | Làm sạch `q`, `category`, `price`, `sizes[]`, `colors[]`, `sale`, `sort`. Giá trị lạ bị bỏ qua chứ không báo lỗi, vì báo lỗi sẽ chuyển hướng về chính URL đó và lặp mãi | TV2 |
| 3 | `ProductController::index` | Có `?category=ao` thì chuyển sang `/danh-muc/ao` (mỗi danh mục một địa chỉ, tốt cho SEO); không có thì gọi `listing()` | TV2 |
| 4 | `ProductController::listing()` | `ProductCatalogService::paginate()` (12 sản phẩm mỗi trang, `withQueryString()` giữ bộ lọc ở link trang), `activeFilterChips()` (chip để gỡ từng điều kiện), `filterOptions()` (danh mục, màu, size, khoảng giá) | TV2 |
| 5 | `ProductCatalogService::paginate()` | `inCategory()` gồm cả danh mục con; lọc giá theo **giá khách thực trả** (giá sale nếu có, biểu thức `Product::FINAL_PRICE_SQL`); size và màu phải thuộc **cùng một** biến thể còn hàng; tìm theo tên (xem [Luồng 3](#luong-3)); sắp xếp mới nhất, bán chạy, giá tăng, giá giảm | TV2 |
| 6 | `client/products/index.blade.php` + `_filters` + `_results` | Cột lọc (trên điện thoại là offcanvas), lưới thẻ sản phẩm, phân trang. Form lọc mang `data-api-url` (API lọc) và `data-page-url` (URL trang) | TV2 |
| 7 | `public/js/filters.js` · `load()` | Đổi ô lọc: dựng tham số từ form, hiện khung xương hồng, gọi `Bloomie.fetchJson(apiUrl)`, thay HTML lưới, `history.pushState` URL trang. Bấm link phân trang hoặc chip: chặn link, gọi `load()`. Nút Back: sự kiện `popstate` tải lại đúng bộ lọc | TV2 |
| 8 | `ProductController::filter` | API dùng **chung** `paginate()` với trang thường, trả `{html, total, title}`; HTML render từ `client/products/_results` nên giao diện tải trang và giao diện lọc giống hệt nhau | TV2 |
| 9 | `filters.js` | Đổi danh mục thì chuyển hẳn trang (tiêu đề, breadcrumb, SEO khác); nút đổi lưới 2, 3, 4 cột nhớ lựa chọn trong `localStorage` | TV2 |

**Test:** `Client/ProductControllerTest` (chỉ hiện sản phẩm đang bán, 12 sản phẩm mỗi trang giữ bộ lọc, danh mục gồm con, chuyển `?category=`, giá trị lạ, API lọc) · `Services/ProductCatalogServiceTest` (lọc giá, lọc size và màu).
**Vấn đáp:** [câu 6](07-cau-hoi-van-dap.md).

---

<a id="luong-3"></a>
## Luồng 3. Gợi ý tìm kiếm

**Mục tiêu:** gõ vào ô tìm kiếm toàn màn hình là thấy gợi ý có ảnh, tên, giá; gõ không dấu "dam" vẫn ra "Đầm".

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `partials/header.blade.php`, `partials/search-overlay.blade.php` | Kính lúp mang `data-search-open`; overlay chứa ô nhập, chip "Tìm kiếm phổ biến" (`config('home.popular_searches')`) và `data-suggest-url` | TV2 |
| 2 | `public/js/search.js` · `open()`, `search()` | Mở overlay, focus ô nhập. Khách **ngừng gõ 300ms** mới gửi (debounce): gõ 7 phím chỉ tốn 1 request. Dưới 2 ký tự thì không gửi | TV2 |
| 3 | `GET /api/tim-kiem/goi-y?q=...` · `SearchController::suggest` | Giới hạn 60 lần mỗi phút. Dưới 2 ký tự trả rỗng; ngược lại gọi `ProductCatalogService::suggest()` (tối đa 6, tên **bắt đầu** bằng từ khóa xếp trước) và `countMatching()` | TV2 |
| 4 | `ProductCatalogService::nameContains()`, `keywordVariants()`, `escapeLike()` | Tạo các cách viết đổi `d` thành `đ` (collation coi a = á nhưng d ≠ đ); thoát ký tự `%`, `_` của LIKE | TV2 |
| 5 | `ProductSuggestionResource` | Chỉ trả các trường JS cần: tên, danh mục, link, ảnh, giá đã định dạng, giá gốc | TV2 |
| 6 | `search.js` · `renderResults()` | Dựng kết quả bằng `createElement` và `textContent` (không chèn HTML từ dữ liệu, chống XSS); link "Xem tất cả" tới `/san-pham?q=...`. Enter thì gửi form tới trang danh sách ([Luồng 2](#luong-2) xử lý `q`) | TV2 |

**Test:** `Client/SearchControllerTest` · `Services/ProductCatalogServiceTest::test_suggestions_put_names_starting_with_keyword_first` · `Client/ProductControllerTest::test_search_lists_products_whose_name_contains_keyword`.
**Vấn đáp:** [câu 9](07-cau-hoi-van-dap.md).

---

<a id="luong-4"></a>
## Luồng 4. Chi tiết sản phẩm, chọn biến thể, xem nhanh

**Mục tiêu:** xem ảnh, chọn màu và size theo tồn kho từng biến thể, đọc đánh giá; xem nhanh trong popup ngay ở trang danh sách.

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `GET /san-pham/{product:slug}` · `ProductController::show` | Sản phẩm bị ẩn thì 404. Nạp sẵn danh mục cha, ảnh, biến thể (sắp theo size, màu), 6 đánh giá đang hiện kèm người viết | TV2 |
| 2 | `ProductCatalogService` · `recentlyViewed()`, `rememberViewed()` | Lấy danh sách "đã xem gần đây" **trước**, rồi mới ghi sản phẩm hiện tại vào session `recently_viewed` (tối đa 8) | TV2 |
| 3 | `ProductCatalogService` · `reviewSummary()`, `related()` | Điểm trung bình và phân bố số sao bằng `GROUP BY rating`, chỉ tính đánh giá đang hiện; sản phẩm liên quan cùng danh mục con, thiếu thì lấy thêm trong danh mục cha | TV2 |
| 4 | `client/products/show.blade.php` | Gallery, `_variant-picker`, bảng size (`partials/size-table`), accordion mô tả, khối đánh giá, `_review-form` ([Luồng 10](#luong-10)), sản phẩm liên quan, đã xem gần đây; thẻ Open Graph và dữ liệu có cấu trúc cho SEO | TV2 |
| 5 | `client/products/_variant-picker.blade.php` | In danh sách biến thể (id, size, màu, tồn kho) vào thuộc tính `data-variants` để JS đọc, không cần gọi thêm API | TV2 |
| 6 | `public/js/product.js` · `initPicker()`, `findVariant()`, `update()` | Chọn màu thì khóa các size hết hàng của màu đó; chọn size thì tìm biến thể, ghi `picker.dataset.selectedVariant`, hiện "Chỉ còn N sản phẩm"; nút cộng trừ số lượng; phóng to ảnh theo vị trí chuột | TV2 |
| 7 | Xem nhanh: `product.js` + `GET /api/san-pham/{slug}/xem-nhanh` · `ProductController::quickView` | Nút `data-quick-view` trên thẻ sản phẩm gọi API, nhận `{html}` render từ `client/products/_quick-view`, đặt vào modal `partials/quick-view-modal`, rồi `Bloomie.initPickers()` gắn lại bộ chọn biến thể | TV2 |

**Test:** `Client/ProductControllerTest` (điểm trung bình chỉ tính đánh giá đang hiện, 404 với sản phẩm ẩn, đã xem gần đây, xem nhanh) · `Services/ProductCatalogServiceTest::test_recently_viewed_keeps_viewing_order_and_skips_current_product`.

---

<a id="luong-5"></a>
## Luồng 5. Thêm vào giỏ ★

**Mục tiêu:** bấm thêm là ảnh sản phẩm bay vào icon giỏ, số trên giỏ tăng, drawer giỏ trượt ra; không tải lại trang.

```mermaid
sequenceDiagram
    actor K as Khách
    participant P as product.js
    participant J as cart.js
    participant C as CartController::store
    participant Q as AddToCartRequest
    participant S as CartService
    K->>P: Bấm nút data-add-to-cart
    P->>P: Lấy id biến thể (chưa chọn size thì nhắc)
    P->>J: Bloomie.cart.add({variantId, quantity, image})
    J->>C: POST /api/gio-hang (X-CSRF-TOKEN, ?view=drawer)
    C->>Q: Kiểm tra biến thể tồn tại, số lượng 1 tới 10
    C->>S: add(variant, quantity): còn bán, đủ tồn kho
    S->>S: Ghi session cart [id biến thể => số lượng]
    C->>S: summary(): đọc lại giá, tồn kho, mã giảm giá, phí ship
    C-->>J: JSON {message, count, total, html}
    J->>J: Ảnh bay vào giỏ, thay HTML drawer, cập nhật số, mở drawer
```

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `components/product-card`, `client/products/_variant-picker`, `client/home` | Ba nơi có nút `data-add-to-cart`: nút size nhanh trên thẻ sản phẩm (mang sẵn `data-variant-id`), nút "Thêm vào giỏ" ở trang chi tiết và xem nhanh, nút size trong thẻ hotspot của lookbook | TV2 |
| 2 | `public/js/product.js` | Lấy id biến thể từ `picker.dataset.selectedVariant` hoặc `data-variant-id`. Chưa chọn size thì hiện toast "Bạn chọn size giúp Bloomie nhé." và rung nhóm size. Có id thì bật trạng thái đang xử lý cho nút rồi gọi `Bloomie.cart.add()` | TV2 |
| 3 | `public/js/cart.js` · `Bloomie.cart.add()` › `callApi()` › `enqueue()` | Gửi `POST` tới `routes.cart` (địa chỉ lấy từ `#bloomie-routes`). **Hàng đợi**: request sau chỉ chạy khi request trước xong, tránh phản hồi cũ ghi đè dữ liệu mới | TV3 |
| 4 | `public/js/app.js` · `Bloomie.fetchJson()` | Thêm tham số `?view=drawer`, header `X-CSRF-TOKEN` và `Accept: application/json`; lỗi thì ném `Error` kèm câu tiếng Việt từ server | TV1 |
| 5 | `routes/web.php` · `api.cart.store` | `POST /api/gio-hang`, có `->block()`: khóa session trong lúc xử lý, 2 lần bấm thật nhanh chạy **lần lượt**, lần sau đọc giỏ đã có món trước | TV3 |
| 6 | `AddToCartRequest` | Số lượng mặc định 1; `product_variant_id` phải tồn tại; số lượng từ 1 tới `config('shop.max_quantity_per_item')` (10) | TV3 |
| 7 | `CartController::store` › `CartService::add()` | Tìm biến thể kèm sản phẩm; `ensureCanBuy`: sản phẩm còn bán, còn hàng, tổng trong giỏ không vượt tồn kho và giới hạn 10; ghi session `cart` dạng `[id biến thể => số lượng]` | TV3 |
| 8 | `CartController` hàm riêng `respond()` › `CartService::summary()` | Đọc lại giá và tồn kho từ CSDL, áp mã giảm giá, tính phí giao hàng, render `client/cart/_content` (bản drawer), trả JSON `{message, count, total, html}` | TV3 |
| 9 | Lỗi | Hết hàng, vượt tồn kho: `ValidationException` thành JSON 422 (vì `bootstrap/app.php` cho `/api/*` nhận lỗi JSON); `fetchJson` ném lỗi, `product.js` hiện toast | TV1, TV3 |
| 10 | `cart.js` · `flyToCart()`, `closeOpenModal()`, `applyPayload()`, `bumpCartIcon()` | Ảnh bay theo đường cong bằng GSAP (bỏ qua nếu bật giảm chuyển động), đồng thời đóng modal xem nhanh; rồi thay HTML drawer, `Bloomie.setCartCount()`, đánh dấu các khung giỏ khác là cũ, đọc câu thông báo cho trình đọc màn hình, nảy icon, mở drawer | TV3 |
| 11 | Lần tải trang sau | Số trên icon giỏ do View Composer của `layouts.app` gọi `CartService::count()` | TV3 |

**Test:** `Client/CartControllerTest` (thêm vào session và trả HTML drawer, 422 khi vượt tồn kho, sản phẩm bị ẩn, thiếu biến thể).
**Vấn đáp:** [câu 11](07-cau-hoi-van-dap.md).
**Dễ nhầm:** `GET` và `POST` dùng chung URL `/api/gio-hang` (`GET` lấy giỏ cho drawer, `POST` thêm món). Số tối đa 10 vừa nằm trong `config/shop.php`, vừa ghi cứng trong `product.js`, đổi một chỗ phải đổi cả hai.

---

<a id="luong-6"></a>
## Luồng 6. Sửa giỏ, xóa dòng, mã giảm giá

**Mục tiêu:** sửa số lượng, xóa món, áp mã giảm giá ngay trong drawer hoặc trang `/gio-hang`, tổng tiền và phí giao hàng cập nhật tức thì.

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `cart.js` · `loadDrawer()` | Bấm icon giỏ (`data-cart-open`) thì mở drawer; lần đầu hoặc khi dữ liệu đã cũ thì gọi `GET /api/gio-hang?view=drawer` (`CartController::show`). Đang ở trang giỏ hoặc thanh toán thì icon đi theo link bình thường | TV3 |
| 2 | `GET /gio-hang` · `CartController::index` | Trang giỏ đầy đủ `client/cart/index` (bản `page` của `_content`); nếu giỏ vừa tự thay đổi (món hết hàng, ngừng bán) thì hiện câu giải thích | TV3 |
| 3 | `cart.js` · `scheduleQuantity()` | Bấm `+` hoặc `−` thì đổi số ngay trên giao diện, **gom** các lần bấm, 0,45 giây sau khi khách ngừng bấm mới gửi `PATCH /api/gio-hang/{variant}`. Gõ số vào ô: kẹp trong khoảng 1 tới tối đa, vượt thì cảnh báo | TV3 |
| 4 | `UpdateCartItemRequest` › `CartController::update` › `CartService::update()` | Kiểm tra số lượng; dòng không còn trong giỏ thì báo tải lại trang; trả JSON như [Luồng 5](#luong-5). Lỗi thì `cart.js` hiện toast và gọi `refresh()` lấy lại số đúng từ server | TV3 |
| 5 | `cart.js` · `removeLine()` › `DELETE /api/gio-hang/{variant}` › `CartService::remove()` | Xóa dòng; nhận id chứ không nhận model để xóa được cả biến thể vừa bị admin xóa | TV3 |
| 6 | Form `data-coupon-form` › `POST /api/ma-giam-gia` | Giới hạn 10 lần mỗi phút (chặn dò mã). `ApplyCouponRequest` › `CartController::applyCoupon` › `CartService::applyCoupon()` › `CouponService::findUsable()`: chuẩn hóa mã thành chữ hoa, kiểm 6 điều kiện, lưu session `cart_coupon` | TV3 |
| 7 | Lỗi mã | 422 với câu cụ thể, ví dụ "Mã giảm giá không tồn tại.", hiện ngay dưới ô nhập (`data-coupon-error`). Bỏ mã: `DELETE /api/ma-giam-gia` | TV3 |
| 8 | `CartService::summary()` | Giỏ giảm xuống dưới mức tối thiểu của mã thì tự bỏ mã kèm thông báo; phí giao hàng tính trên tiền **sau giảm** (`shippingFeeFor()`): từ 499.000₫ miễn phí, dưới mức đó 30.000₫; thanh tiến trình "miễn phí giao hàng" | TV3 |

**Test:** `Client/CartControllerTest` (sửa số lượng, xóa dòng, ngưỡng 498.000₫ và 499.000₫, mã có trần, mã dưới mức tối thiểu, tự bỏ mã, trang giỏ bỏ món hết hàng) · `Services/CouponServiceTest`.
**Vấn đáp:** [câu 11, 13](07-cau-hoi-van-dap.md).

---

<a id="luong-7"></a>
## Luồng 7. Thanh toán, đặt hàng, trang thành công VietQR ★

**Mục tiêu:** khách điền thông tin nhận hàng, chọn COD hoặc chuyển khoản, bấm đặt hàng. Hệ thống tạo đơn an toàn kể cả khi 2 người cùng mua món cuối cùng, rồi hiện mã VietQR nếu chuyển khoản.

```mermaid
sequenceDiagram
    actor K as Khách
    participant C as CheckoutController
    participant Q as CheckoutRequest
    participant O as OrderService::place
    participant DB as MySQL
    K->>C: POST /thanh-toan (form checkoutForm)
    C->>Q: Kiểm tra người nhận, số điện thoại, phương thức
    C->>O: place(user, dữ liệu đã kiểm tra)
    O->>DB: BEGIN
    O->>DB: SELECT biến thể ... ORDER BY id FOR UPDATE (khóa dòng)
    O->>O: buildLines: kiểm tra tồn kho, chụp lại tên, size, màu, giá
    O->>DB: SELECT mã giảm giá ... FOR UPDATE, kiểm tra lại
    O->>DB: INSERT orders, INSERT order_items
    O->>DB: UPDATE tồn kho, UPDATE lượt dùng mã
    O->>DB: COMMIT
    O->>O: Xóa giỏ trong session
    C-->>K: Chuyển tới /dat-hang-thanh-cong/{mã đơn}
```

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `GET /thanh-toan` (middleware `auth`) | Chưa đăng nhập thì chuyển tới `/dang-nhap`, Laravel ghi nhớ trang định vào; đăng nhập xong `redirect()->intended()` đưa quay lại | TV1, TV3 |
| 2 | `CheckoutController::index` | Giỏ trống thì về `/gio-hang` kèm thông báo; ngược lại hiện `client/checkout/index`: form `#checkoutForm` điền sẵn họ tên, số điện thoại, địa chỉ từ hồ sơ; danh sách `PaymentMethod::cases()` | TV3 |
| 3 | `client/cart/_content.blade.php` (bản `checkout`) | Khối tóm tắt bên phải chứa nút "Đặt hàng". Nút nằm **ngoài** thẻ form, gắn vào form bằng thuộc tính `form="checkoutForm"` | TV3 |
| 4 | `POST /thanh-toan` (`->block()`) + `app.js` | Chống đặt 2 đơn: `app.js` chặn gửi form lần 2, `->block()` bắt request thứ hai chờ request đầu xong, khi đó giỏ đã trống nên bị từ chối | TV1, TV3 |
| 5 | `CheckoutRequest` | Tên người nhận, số điện thoại (bỏ khoảng trắng, 10 số bắt đầu bằng 0), địa chỉ, ghi chú, phương thức thanh toán phải thuộc enum `PaymentMethod` | TV3 |
| 6 | `CheckoutController::store` › `OrderService::place()` | Lấy giỏ và mã từ `CartService`; giỏ trống thì báo lỗi | TV3 |
| 7 | `OrderService::place()` · `DB::transaction(attempts: 3)` | Khóa các dòng biến thể bằng `lockForUpdate()`, sắp theo id để tránh deadlock; `buildLines()` gom **mọi** lỗi tồn kho một lượt và chụp lại thông tin sản phẩm; `lockCoupon()` khóa mã rồi `CouponService::ensureUsable()`; `CartService::shippingFeeFor()`; tạo đơn với `Order::generateCode()` và tiền do **server** tự tính; `createMany()` các dòng đơn; trừ tồn kho; tăng lượt dùng mã | TV3 |
| 8 | Sau transaction | `CartService::clear()` xóa giỏ và mã. Có lỗi thì transaction tự hoàn tác, khách quay lại trang thanh toán kèm câu báo món nào hết hàng | TV3 |
| 9 | `GET /dat-hang-thanh-cong/{order:code}` (`can:view,order`) | Tìm đơn theo **mã**; `OrderPolicy::view` chỉ cho chủ đơn xem, người khác nhận 403 | TV1, TV3 |
| 10 | `CheckoutController::success` › `VietQrService` | `isNeededFor()`: đơn chuyển khoản, chưa thanh toán, chưa hủy hay hoàn thành. `imageUrl()` ghép link ảnh `img.vietqr.io` với ngân hàng, số tài khoản từ `.env`, số tiền, nội dung là mã đơn. View `client/checkout/success` kèm `_vietqr`, `client/account/orders/_items`, `_totals`; nút sao chép xử lý trong `cart.js` | TV3 |

**Test:** `Client/CheckoutControllerTest` (chưa đăng nhập bị chuyển, đặt hàng trừ kho và xóa giỏ, vượt tồn kho thì không tạo đơn: ba test này thuộc nhóm `de-bai`; ghi nhận mã giảm giá, phí giao hàng tính sau giảm, bỏ qua giá và trạng thái do trình duyệt gửi lên, VietQR chỉ hiện với đơn chuyển khoản chưa thanh toán, không mở được trang thành công của người khác) · phép thử khóa tồn kho 2 tiến trình trên MySQL ghi ở [`docs/04`](04-giai-doan-4-mua-hang.md), mục 8.
**Vấn đáp:** [câu 12, 14, 15](07-cau-hoi-van-dap.md).
**Dễ nhầm:** test PHPUnit chạy SQLite, không có khóa dòng, nên không chứng minh được `lockForUpdate()`; phần đó kiểm thủ công trên MySQL.

---

<a id="luong-8"></a>
## Luồng 8. Đơn của tôi, hủy đơn

**Mục tiêu:** khách xem lịch sử đơn, lọc theo trạng thái, xem chi tiết có timeline, tự hủy đơn còn chờ xác nhận và được hoàn kho.

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `GET /tai-khoan/don-hang` · `Client\OrderController::index` | `OrderStatus::tryFrom(?status)`: giá trị lạ coi như xem tất cả; chỉ lấy đơn của chính khách, nạp sẵn dòng đơn, 8 đơn mỗi trang; đếm số đơn từng trạng thái bằng **một** truy vấn `GROUP BY` | TV3 |
| 2 | `GET /tai-khoan/don-hang/{order:code}` (`can:view,order`) · `show` | Nạp dòng đơn, biến thể, sản phẩm, mã giảm giá; đơn hoàn thành thì tìm các sản phẩm khách đã đánh giá để hiện "Đã đánh giá"; VietQR nếu còn cần; danh sách lý do hủy `CancelOrderRequest::REASONS` | TV3 |
| 3 | `client/account/orders/show.blade.php` | Dùng `_timeline` (các bước của `OrderStatus::flow()`), `_items`, `_totals`, `_vietqr`; form hủy có `data-confirm` để `app.js` hỏi lại | TV3 |
| 4 | `POST /tai-khoan/don-hang/{code}/huy` (`can:cancel,order`, `->block()`) | `OrderPolicy::cancel`: phải là chủ đơn **và** đơn đang "Chờ xác nhận" | TV1, TV3 |
| 5 | `CancelOrderRequest` | Lý do phải nằm trong danh sách; chọn "Lý do khác" thì bắt buộc ghi rõ; `reasonText()` đổi mã lý do thành câu đầy đủ | TV3 |
| 6 | `OrderService::cancel(order, lý do, byCustomer: true)` | Trong transaction: khóa đơn, kiểm tra `canTransitionTo(Cancelled)`, cộng lại tồn kho từng dòng, trả 1 lượt dùng mã, lưu lý do, đổi trạng thái | TV3 |

**Test:** `Client/OrderControllerTest` (chỉ thấy đơn của mình, lọc theo trạng thái, không xem được đơn người khác, hủy đơn chờ xác nhận hoàn kho và lượt mã thuộc nhóm `de-bai`, không hủy được đơn đã xác nhận, chọn "Lý do khác" phải ghi rõ) · `Policies/OrderPolicyTest` · `Unit/Enums/OrderStatusTest`.
**Vấn đáp:** [câu 4, 15](07-cau-hoi-van-dap.md).

---

<a id="luong-9"></a>
## Luồng 9. Yêu thích

**Mục tiêu:** bấm trái tim để lưu sản phẩm; khách chưa đăng nhập được đưa tới trang đăng nhập rồi quay lại đúng chỗ.

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `components/product-card`, `client/products/_variant-picker` | Nút trái tim mang `data-wishlist-toggle` và `data-product-id`; trái tim đã tô đỏ hay chưa lấy từ `wishlist_product_ids()` trong `app/helpers.php` (1 truy vấn cho cả trang) | TV2 |
| 2 | `product.js` › `Bloomie.wishlist.toggle()` (`wishlist.js`) | Bỏ qua cú bấm trùng khi đang chờ server; gửi `POST /api/yeu-thich/{product}` | TV2, TV3 |
| 3 | Chưa đăng nhập | Route có middleware `auth`, yêu cầu `fetch` nhận 401; `wishlist.js` hiện toast rồi chuyển tới `/dang-nhap?redirect=<trang đang xem>`; `LoginController::create` chỉ nhận đường dẫn nội bộ làm điểm quay lại | TV1, TV3 |
| 4 | `WishlistController::toggle` | Sản phẩm bị ẩn thì 404; `wishlistProducts()->toggle()` của quan hệ nhiều-nhiều: có thì xóa, chưa có thì thêm; trả `{active, message}` | TV3 |
| 5 | `wishlist.js` | `Bloomie.setWishlistState()` (định nghĩa trong `product.js`) đổi **mọi** trái tim của sản phẩm trên trang; ở trang `/yeu-thich` bỏ tim thì thẻ mờ dần rồi biến mất, hết sản phẩm thì tải lại trang để hiện khối trống | TV3 |
| 6 | `GET /yeu-thich` · `WishlistController::index` | Chỉ hiện sản phẩm còn bán, nạp sẵn ảnh và biến thể | TV3 |

**Test:** `Client/WishlistControllerTest` (401 khi chưa đăng nhập, thêm, bỏ, 404 với sản phẩm ẩn, trang chỉ hiện sản phẩm còn bán).

---

<a id="luong-10"></a>
## Luồng 10. Đánh giá sản phẩm

**Mục tiêu:** chỉ khách đã nhận hàng mới viết được đánh giá, mỗi người một đánh giá cho mỗi sản phẩm và sửa được.

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `AppServiceProvider` · View Composer `client.products._review-form` | Tự cấp cho form: `$userReview` (đánh giá khách đã viết, nếu có) và `$reviewPermission` = `Gate::forUser($user)->inspect('create', ...)`, tức kết quả của `ReviewPolicy::create` kèm lý do chưa được viết (chỉ tính khi đã đăng nhập và chưa đánh giá) | TV3 |
| 2 | `ReviewPolicy::create` | Được viết khi có đơn **hoàn thành** chứa sản phẩm và chưa đánh giá sản phẩm đó; `update`: chỉ chủ đánh giá | TV3 |
| 3 | `client/products/_review-form.blade.php` | Khách vãng lai thấy lời mời đăng nhập; khách chưa đủ điều kiện thấy lý do; khách đủ điều kiện thấy form chọn sao; đã viết thì form chuyển thành "Đánh giá của bạn" để sửa | TV3 |
| 4 | `client/account/orders/_items.blade.php` | Đơn hoàn thành có nút "Viết đánh giá" từng sản phẩm dẫn tới form | TV3 |
| 5 | `POST /san-pham/{slug}/danh-gia` (`can:create`) › `ReviewRequest` › `ReviewController::store` | Kiểm tra số sao 1 tới 5, nhận xét; `createOrFirst()` để gửi trùng 2 lần không lỗi; quay về `#reviews` của trang sản phẩm kèm toast cảm ơn | TV3 |
| 6 | `PUT /danh-gia/{review}` (`can:update,review`) › `ReviewController::update` | Sửa đánh giá của chính mình | TV3 |
| 7 | Trang chi tiết | Điểm trung bình chỉ tính đánh giá đang hiện; admin ẩn đánh giá ở [Luồng 16](#luong-16) | TV2 |

**Test:** `Client/ReviewControllerTest` · `Policies/ReviewPolicyTest` (ma trận quyền theo từng trạng thái đơn).

---

<a id="luong-11"></a>
## Luồng 11. Liên hệ, trang tĩnh

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `GET /lien-he` · `ContactController::create` | Form liên hệ; khách đã đăng nhập được điền sẵn họ tên, email, số điện thoại | TV2 |
| 2 | `POST /lien-he` (`throttle:5,1`) › `ContactRequest` | Mỗi IP tối đa 5 lần mỗi phút; kiểm tra họ tên, email, số điện thoại, nội dung từ 10 tới 2000 ký tự; ô bẫy `website` bị CSS ẩn, robot điền vào thì bị chặn | TV2 |
| 3 | `ContactController::store` | Lưu `Contact`, quay lại trang liên hệ kèm toast cảm ơn; quản trị đọc ở `/admin/contacts` ([Luồng 16](#luong-16)) | TV2 |
| 4 | `GET /gioi-thieu` · `PageController::about` | Trang giới thiệu, danh sách nhóm lấy từ `config('shop.team')` | TV2 |
| 5 | `GET /huong-dan-chon-size` · `PageController::sizeGuide` | Bảng số đo từ `config('shop.size_chart')` (`partials/size-table`), công cụ gợi ý size theo chiều cao, cân nặng chạy bằng script riêng của trang | TV2 |
| 6 | Bản tin ở footer · `app.js` | Chỉ kiểm tra định dạng email và cảm ơn, **không** gửi lên server vì CSDL chưa có bảng lưu bản tin | TV1 |

**Test:** `Client/ContactControllerTest` (lưu tin, validation, ô bẫy, tin thứ 6 trong 1 phút nhận 429) · `Client/PageControllerTest`.

---

<a id="luong-12"></a>
## Luồng 12. Đăng ký, đăng nhập, đăng xuất ★

**Mục tiêu:** đăng nhập an toàn (chặn dò mật khẩu, chống chiếm phiên, chặn tài khoản bị khóa), xong thì đưa người dùng về đúng trang đang định vào.

```mermaid
sequenceDiagram
    actor K as Khách
    participant L as LoginController
    participant R as LoginRequest
    participant RL as RateLimiter
    participant A as Auth
    participant DB as MySQL
    K->>L: GET /dang-nhap?redirect=/san-pham/dam-lua
    L->>L: Đường dẫn nội bộ thì ghi vào url.intended
    L-->>K: Form đăng nhập
    K->>R: POST /dang-nhap (email, mật khẩu, CSRF)
    R->>R: Chuẩn hóa email, kiểm tra rules
    R->>RL: Email này từ IP này đã sai 5 lần trong 1 phút chưa?
    R->>A: Auth::attempt(email, mật khẩu, ghi nhớ)
    A->>DB: SELECT * FROM users WHERE email = ?
    A->>A: So mật khẩu với chuỗi bcrypt
    R->>R: Tài khoản bị khóa thì đăng xuất ngay, báo lỗi
    L->>L: session()->regenerate()
    L-->>K: Về trang định vào, nếu không có thì trang chủ hoặc trang quản trị
```

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `partials/header.blade.php`, `partials/mobile-menu.blade.php` | Khách vãng lai thấy biểu tượng dẫn tới `/dang-nhap`; đã đăng nhập thì thấy menu tài khoản (quản trị viên có thêm "Trang quản trị") và nút đăng xuất | TV2 |
| 2 | `GET /dang-nhap` (middleware `guest`) · `LoginController::create` | Người đã đăng nhập mở trang này bị đưa về trang chủ (`redirectUsersTo` trong `bootstrap/app.php`). Có `?redirect=` là đường dẫn nội bộ (bắt đầu bằng `/`, không phải `//`) thì ghi vào `url.intended`; nhận cả `http://...` sẽ thành lỗi chuyển hướng sang trang giả mạo (open redirect) | TV1, TV3 |
| 3 | `auth/login.blade.php` | Form `novalidate` để mọi lỗi đều là câu tiếng Việt từ server; ô nhập dùng `<x-input>`; khi `APP_ENV=local` hiện sẵn 2 tài khoản demo | TV1 |
| 4 | `POST /dang-nhap` · `LoginRequest` | `prepareForValidation()` đổi email thành chữ thường, bỏ khoảng trắng. `authenticate()`: sai quá 5 lần trong 1 phút (đếm theo email + IP) thì báo chờ; `Auth::attempt()` so mật khẩu với chuỗi bcrypt; sai thì tăng bộ đếm và báo "Email hoặc mật khẩu không đúng."; đúng nhưng `is_active = false` thì đăng xuất ngay và báo tài khoản bị khóa | TV1 |
| 5 | `LoginController::store` | `session()->regenerate()` cấp mã phiên mới (chống session fixation); `redirect()->intended()` về trang định vào, không có thì quản trị viên vào `/admin`, khách về trang chủ, kèm toast chào mừng | TV1 |
| 6 | Lỗi form | `ValidationException` ở trang thường: Laravel quay lại form kèm `$errors` và giá trị cũ; `<x-input>` hiện lỗi ngay dưới ô, không bao giờ điền lại mật khẩu | TV1 |
| 7 | `GET` và `POST /dang-ky` · `RegisterRequest` › `RegisterController::store` | Chuẩn hóa họ tên, email, số điện thoại (chỉ giữ chữ số); email chưa có tài khoản; mật khẩu tối thiểu 8 ký tự và khớp ô nhập lại. `User::create($request->validated())`: `role`, `is_active` không nằm trong `$fillable` nên form bị sửa để gửi `role=admin` cũng vô ích; cast `hashed` tự băm mật khẩu. Tạo xong thì `Auth::login()`, cấp mã phiên mới, về trang chủ kèm lời mời dùng mã BLOOMIE10 | TV1 |
| 8 | `POST /dang-xuat` · `LoginController::destroy` | Nút đăng xuất là form POST có CSRF (link GET thì trang web khác có thể lừa trình duyệt đăng xuất). `Auth::logout()`, xóa sạch session, tạo CSRF token mới | TV1 |

**Test:** `Auth/LoginControllerTest` (chào mừng, quản trị viên vào thẳng `/admin`, đổi mã phiên, lần thứ 6 bị chặn dù đúng mật khẩu, tài khoản bị khóa, ghi nhớ đăng nhập, đăng xuất, `?redirect=` nội bộ và trang ngoài) · `Auth/RegisterControllerTest` (băm mật khẩu, bỏ qua `role` gửi lén, trùng email).
**Vấn đáp:** [câu 2, 3, 5](07-cau-hoi-van-dap.md).

---

<a id="luong-13"></a>
## Luồng 13. Hồ sơ, đổi mật khẩu

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `GET /tai-khoan` (middleware `auth`) · `AccountController::edit` | Trang `client/account/edit` gồm menu tài khoản `partials/account-nav` và 2 form trên cùng một trang | TV1 |
| 2 | `PUT /tai-khoan` · `UpdateProfileRequest` › `AccountController::update` | Chuẩn hóa email, số điện thoại, địa chỉ; email phải chưa thuộc tài khoản **khác** (`Rule::unique(...)->ignore()` nên giữ nguyên email của mình vẫn hợp lệ); `update($request->validated())` | TV1 |
| 3 | `PUT /tai-khoan/mat-khau` · `UpdatePasswordRequest` › `AccountController::updatePassword` | Rule `current_password` bắt nhập đúng mật khẩu cũ; mật khẩu mới tối thiểu 8 ký tự, khác mật khẩu cũ, khớp ô nhập lại. Cast `hashed` của `User` tự băm | TV1 |
| 4 | Túi lỗi riêng | `UpdatePasswordRequest` khai báo `$errorBag = 'updatePassword'`; các ô của form mật khẩu dùng `<x-input ... bag="updatePassword">`, nhờ vậy lỗi của form này không hiện lẫn sang form hồ sơ | TV1 |

Địa chỉ, số điện thoại lưu ở đây được điền sẵn vào form thanh toán ([Luồng 7](#luong-7)) và form liên hệ ([Luồng 11](#luong-11)).

**Test:** `Client/AccountControllerTest` (chưa đăng nhập bị chuyển, chuẩn hóa email và số điện thoại, giữ email của mình, trùng email người khác, sai mật khẩu cũ, mật khẩu mới trùng mật khẩu cũ).

---

<a id="luong-14"></a>
## Luồng 14. Vào trang quản trị, trang Tổng quan và biểu đồ

**Mục tiêu:** chỉ quản trị viên vào được `/admin`; trang Tổng quan hiện 4 thẻ số liệu, 2 biểu đồ, top sản phẩm, top khách, đơn mới nhất.

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `routes/web.php` · nhóm `prefix('admin')` | Mọi route quản trị nằm trong một nhóm có middleware `['auth', 'admin']` và tên bắt đầu bằng `admin.` | TV4 |
| 2 | `auth` rồi `EnsureUserIsAdmin` (alias `admin` khai báo trong `bootstrap/app.php`) | Chưa đăng nhập thì về `/dang-nhap`. Đã đăng nhập mà `isAdmin()` sai thì `abort(403, 'Khu vực này chỉ dành cho quản trị viên.')`, trang `errors/403` hiện đúng câu đó | TV1 |
| 3 | `Admin\DashboardController::index` | Nhận `DashboardService` qua tham số (Laravel tự tạo), gom 6 nhóm số liệu đưa cho view | TV4 |
| 4 | `DashboardService` | `summaryCards()`: doanh thu tháng này so với **cùng kỳ** tháng trước, số đơn chờ xác nhận, số khách, số biến thể sắp hết hàng của sản phẩm đang bán. `revenueByMonth(6)`, `revenueByCategory()` (danh mục con gộp về danh mục gốc bằng `LEFT JOIN` bảng `categories` lần hai và `COALESCE`), `topProducts(5)`, `topCustomers(5)`, `latestOrders(5)`. Doanh thu chỉ tính đơn **hoàn thành**; câu SQL thuần tương đương ghi ngay trên mỗi hàm | TV4 |
| 5 | `DashboardService` hàm riêng `monthExpression()` | MySQL dùng `DATE_FORMAT`, SQLite của PHPUnit dùng `strftime`: cùng một code chạy được cả khi demo lẫn khi test | TV4 |
| 6 | `layouts/admin.blade.php` + View Composer `layouts.admin` | Khung gồm `admin/partials/sidebar` và `admin/partials/topbar`; View Composer trong `AppServiceProvider` cấp `$pendingOrdersCount`, `$unreadContactsCount` cho số nhỏ cạnh menu "Đơn hàng", "Liên hệ" | TV4 |
| 7 | `admin/dashboard.blade.php` | `@push('scripts')` nạp Chart.js chỉ ở trang này; in số liệu biểu đồ vào thẻ `<script type="application/json" id="dashboardCharts">` bằng `@json()`; thẻ số liệu có `data-count-up` | TV4 |
| 8 | `public/js/admin.js` | Đếm số tăng dần; đọc `#dashboardCharts`, vẽ biểu đồ đường (`#revenueChart`) và biểu đồ tròn khuyết (`#categoryChart`) bằng màu lấy từ biến CSS của thương hiệu. `layouts.admin` đặt `admin.js` **sau** `@stack('scripts')` nên Chart.js luôn chạy xong trước | TV4 |

**Test:** `Admin/DashboardControllerTest` (khách vãng lai bị chuyển, khách hàng nhận 403 ở mọi trang quản trị, quản trị viên mở được mọi trang) · `Services/DashboardServiceTest` (so cùng kỳ, tháng không có đơn vẫn có cột 0, gộp danh mục con, top sản phẩm, top khách, sắp hết hàng).
**Vấn đáp:** [câu 4, 16, 17](07-cau-hoi-van-dap.md).

---

<a id="luong-15"></a>
## Luồng 15. Quản lý sản phẩm, biến thể, ảnh ★

**Mục tiêu:** một form lưu cùng lúc thông tin sản phẩm, nhiều dòng biến thể (size, màu, SKU, tồn kho) và nhiều ảnh; lỗi giữa chừng thì không để lại dữ liệu hay file rác.

```mermaid
sequenceDiagram
    actor A as Quản trị viên
    participant J as admin.js
    participant C as Admin ProductController
    participant R as ProductRequest
    participant S as ProductAdminService
    participant I as ImageUploadService
    participant DB as MySQL
    A->>J: Thêm dòng biến thể, đổi thứ tự ảnh, chọn ảnh mới
    J->>J: Nhân bản mẫu dòng (thay __INDEX__), xem trước ảnh
    A->>C: POST /admin/products (multipart, CSRF)
    C->>R: Chuẩn hóa giá, SKU, mã màu, kiểm tra rules và after()
    C->>S: create(productData, variantRows, newImages)
    S->>I: store(ảnh, products): tên file ngẫu nhiên
    S->>DB: BEGIN, INSERT products, product_variants, product_images, UPDATE thumbnail, COMMIT
    S-->>C: Product (lỗi thì xóa các file vừa lưu)
    C-->>A: Chuyển tới trang sửa kèm thông báo
```

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `GET /admin/products` · `Admin\ProductController::index` | Tham số lọc qua `Validator::make(...)->valid()`: giá trị lạ bị bỏ qua. Tìm theo tên hoặc SKU, lọc danh mục, trạng thái, sắp hết hàng; `withSum` tổng tồn kho và `withCount` số biến thể sắp hết bằng truy vấn con thay vì nạp mọi biến thể; 15 sản phẩm mỗi trang | TV4 |
| 2 | `PATCH /admin/products/{product}/toggle` · `toggle()` › `ProductAdminService::toggle()` | Nút bật tắt "Đang bán", "Nổi bật" ngay trong bảng; `field` phải thuộc `TOGGLE_FIELDS`, không đổi được cột khác | TV4 |
| 3 | `create()`, `edit()` › `admin/products/create`, `edit` › `_form`, `_variant-row` | Form dùng chung cho thêm và sửa; trang sửa nạp sẵn ảnh và biến thể sắp theo size, màu | TV4 |
| 4 | `public/js/admin.js` | `data-variant-add` chèn dòng mới từ `data-variant-template` (thay `__INDEX__` bằng số thứ tự), `data-variant-remove` xóa dòng; `data-image-move` đổi thứ tự ảnh, các ô ẩn `image_order[]` đi theo; `URL.createObjectURL` xem trước ảnh sắp tải lên | TV4 |
| 5 | `ProductRequest` | `prepareForValidation()`: tự tạo slug, bỏ dấu chấm trong ô giá ("350.000" thành 350000), ô checkbox không tick thành `false`, chuẩn hóa từng dòng biến thể. `rules()`: tối đa 8 ảnh, mỗi ảnh JPG, PNG, WEBP không quá 2MB (kiểm tra nội dung file, không tin đuôi), giá sale nhỏ hơn giá gốc, 1 tới 30 biến thể, mã màu `#RRGGBB`, SKU không trùng. `after()`: 2 dòng trùng cả size lẫn màu | TV4 |
| 6 | `ProductAdminService::create()`, `update()` | Lưu file **trước** transaction (transaction chỉ hoàn tác được CSDL); trong transaction: lưu sản phẩm, `syncVariants()` (xóa dòng đã bỏ trước, sửa dòng có id, thêm dòng mới, tự sinh SKU dạng `BL007-M-HONGPHAN` nếu để trống), `syncImages()` (xếp ảnh cũ theo thứ tự mới, nối ảnh mới, cập nhật ảnh đại diện). Có lỗi thì xóa các file vừa lưu rồi ném lỗi tiếp | TV4 |
| 7 | `ImageUploadService::store()` | `$file->store('products', 'public')`: tên ngẫu nhiên 40 ký tự, đuôi theo nội dung thật; file nằm ở `storage/app/public/products`, hiện ra web qua `public/storage` (lệnh `php artisan storage:link`) và helper `image_url()` | TV4 |
| 8 | `DELETE /admin/products/{product}` · `ProductAdminService::delete()` | Xóa sản phẩm: khóa ngoại tự xóa ảnh, biến thể, đánh giá, yêu thích; dòng đơn cũ chỉ mất liên kết biến thể (`SET NULL`) nhưng vẫn đủ tên, giá nhờ dữ liệu chụp lại. Xóa CSDL xong mới xóa file | TV4 |
| 9 | `DELETE /admin/products/images/{image}` · `ProductAdminService::deleteImage()` | Xóa một ảnh, ảnh kế tiếp tự lên làm ảnh đại diện. `ImageUploadService::delete()` bỏ qua link picsum và ảnh mẫu `images/seed/...` vì đó không phải file quản trị viên tải lên | TV4 |

**Test:** `Admin/ProductControllerTest` (tạo kèm biến thể, ảnh, SKU tự sinh; từ chối file không phải ảnh, ảnh quá 2MB, trùng size và màu, SKU trùng, giá sale không nhỏ hơn giá gốc; đồng bộ biến thể và thứ tự ảnh; xóa sản phẩm giữ lịch sử đơn; tìm theo SKU) · `Services/ImageUploadServiceTest`.
**Vấn đáp:** [câu 19](07-cau-hoi-van-dap.md).

---

<a id="luong-16"></a>
## Luồng 16. Mẫu CRUD chung của trang quản trị

Danh mục và mã giảm giá đi theo **cùng một mẫu**; đánh giá, liên hệ, khách hàng là bản rút gọn của mẫu đó. Hiểu mẫu này là đọc được mọi controller còn lại trong `app/Http/Controllers/Admin`.

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `routes/web.php` · `Route::resource(...)` | Sinh sẵn các route `index`, `create`, `store`, `edit`, `update`, `destroy`; `except('show')` hoặc `only([...])` bỏ route không dùng. Route riêng như `toggle`, `read` khai báo **trước** `resource` | TV4 |
| 2 | `index()` | Lọc bằng `Validator::make($request->query(), ...)->valid()`, nạp sẵn quan hệ, `paginate(15)->withQueryString()`. Ô lọc có `data-auto-submit`: `admin.js` gửi form ngay khi đổi lựa chọn | TV4 |
| 3 | `create()`, `edit()` › `_form.blade.php` | Một form dùng cho cả thêm và sửa; trang thêm nhận model rỗng có sẵn giá trị mặc định | TV4 |
| 4 | `store()`, `update()` › Form Request | `CategoryRequest`, `CouponRequest`: `prepareForValidation()` chuẩn hóa, `rules()`, `after()` kiểm tra chéo nhiều ô, rồi hàm lấy dữ liệu sạch `categoryData()`, `couponData()`. Lưu xong chuyển về danh sách kèm toast | TV4 |
| 5 | `destroy()` › `admin/partials/delete-button` | Nút xóa là form `DELETE` có `data-confirm`; `app.js` mở hộp xác nhận `Bloomie.confirm()` trước khi gửi | TV4, TV1 |
| 6 | Lỗi | Validation sai: quay lại form kèm lỗi dưới từng ô. Lỗi nghiệp vụ (VD xóa danh mục còn sản phẩm): `back()->with('error', ...)` hiện toast đỏ | TV4 |

| Màn hình | Route | Điểm khác mẫu chung |
|---|---|---|
| Danh mục `Admin\CategoryController` | `resource` trừ `show` | Chỉ 2 cấp: cha phải là danh mục gốc, danh mục đang có con không được làm con. Ảnh qua `ImageUploadService`, thay ảnh thì xóa file cũ. Chặn xóa khi còn danh mục con hoặc sản phẩm, báo rõ lý do (khóa ngoại `RESTRICT` vẫn là lớp chặn cuối) |
| Mã giảm giá `Admin\CouponController` | `resource` trừ `show` | Mã tự viết hoa; loại `CouponType` phần trăm hoặc số tiền, loại số tiền bỏ ô "giảm tối đa" (`admin.js` ẩn ô bằng `data-coupon-type`); ngày hết hạn tính tới 23:59:59; số lượt tối đa không nhỏ hơn số lượt đã dùng; `used_count` không có trong form, chỉ `OrderService` được đổi. Xóa mã thì đơn cũ giữ nguyên số tiền giảm |
| Đánh giá `Admin\ReviewController` | `index`, `destroy` + `toggle` | Lọc theo hiện, ẩn, số sao, từ khóa. `toggle` đổi `is_visible` bằng gán trực tiếp vì cột này không nằm trong `$fillable` |
| Liên hệ `Admin\ContactController` | `index`, `show`, `destroy` + `read` | Tin chưa đọc lên đầu; `markRead()`; trang chi tiết in nội dung đã escape, giữ xuống dòng |
| Khách hàng `Admin\UserController` | `index`, `show` + `toggle` | Xem [Luồng 18](#luong-18) |

**Test:** `Admin/CategoryControllerTest` · `Admin/CouponControllerTest` · `Admin/ReviewControllerTest` · `Admin/ContactControllerTest`.
**Vấn đáp:** [câu 5](07-cau-hoi-van-dap.md).

---

<a id="luong-17"></a>
## Luồng 17. Quản lý đơn hàng: lọc, đổi trạng thái, xác nhận thanh toán, in ★

**Mục tiêu:** đơn chỉ đi đúng luồng Chờ xác nhận › Đã xác nhận › Đang giao › Hoàn thành, hoặc bị hủy khi hàng chưa rời kho. Luồng được kiểm tra ở **server**, ẩn nút trên giao diện chỉ để dễ dùng.

```mermaid
sequenceDiagram
    actor A as Quản trị viên
    participant V as admin/orders/show
    participant C as Admin OrderController
    participant R as UpdateOrderStatusRequest
    participant S as OrderService
    participant DB as MySQL
    V->>V: Chỉ hiện nút cho các trạng thái trong nextStatuses()
    A->>C: PATCH /admin/orders/{id}/status (status=shipping)
    C->>R: status thuộc OrderStatus, chọn hủy thì bắt buộc ghi lý do
    C->>S: changeStatus(order, next, reason)
    alt Chuyển sang Đã hủy
        S->>S: cancel(): khóa đơn, cộng lại tồn kho, trả lượt mã giảm giá
    else Trạng thái khác
        S->>DB: SELECT đơn FOR UPDATE
        S->>S: canTransitionTo(next), sai luồng thì báo lỗi
        S->>DB: UPDATE status (Hoàn thành thì is_paid = true)
    end
    C-->>A: Quay lại trang đơn kèm thông báo
```

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `GET /admin/orders` · `Admin\OrderController::index` | Lọc theo trạng thái, phương thức thanh toán, mã đơn, khoảng ngày. Ngày lọc bằng so sánh khoảng (`>=` đầu ngày, `<=` cuối ngày) thay cho `whereDate()` để MySQL dùng được index; số đơn từng tab trạng thái đếm bằng **một** câu `GROUP BY` | TV4 |
| 2 | `GET /admin/orders/{order}` · `show()` | Route tìm đơn theo **id** (phía khách tìm theo mã đơn). View `admin/orders/show` dùng lại `client/account/orders/_timeline` và `_totals` của TV3; chỉ hiện nút cho các bước kế tiếp hợp lệ `OrderStatus::nextStatuses()`; lỗi từ server hiện ở `<x-alert>` đầu trang | TV4 |
| 3 | `PATCH /admin/orders/{order}/status` · `UpdateOrderStatusRequest` | Chỉ kiểm tra giá trị: `status` phải thuộc enum `OrderStatus`, chọn hủy thì phải có lý do; `nextStatus()` đổi chuỗi thành enum | TV4 |
| 4 | `OrderService::changeStatus()` | Hủy thì gọi `cancel()` của [Luồng 8](#luong-8) với `byCustomer: false` (quản trị viên hủy được cả đơn đã xác nhận), có hoàn kho và trả lượt mã. Trạng thái khác: khóa dòng đơn, `canTransitionTo()` sai thì báo "Không thể chuyển đơn từ ... sang ...". Chuyển sang Hoàn thành thì đặt `is_paid = true` vì shipper đã thu tiền COD | TV4 bổ sung vào file của TV3 |
| 5 | `PATCH /admin/orders/{order}/paid` · `OrderService::markPaid()` | Quản trị viên đối chiếu sao kê (nội dung chuyển khoản là mã đơn) rồi xác nhận. Từ chối đơn đã hủy hoặc đã đánh dấu từ trước | TV4 |
| 6 | Hộp xác nhận | Các form đổi trạng thái, hủy, xác nhận thanh toán đều có `data-confirm`, `app.js` hỏi lại trước khi gửi | TV1 |
| 7 | `GET /admin/orders/{order}/in` · `print()` › `admin/orders/print` | Trang hóa đơn riêng, không dùng `layouts.admin`; nút "In hóa đơn" gọi `window.print()`, khối `@media print` trong `admin.css` ẩn nút, bỏ màu nền, vừa khổ A4 | TV4 |

**Test:** `Admin/OrderControllerTest` (chuyển đúng bước; từ chối nhảy bước và quay lui, 2 test này thuộc nhóm `de-bai`; hoàn thành đơn COD thì đã thanh toán; hủy đơn đã xác nhận hoàn kho và lượt mã; hủy cần lý do; không hủy được đơn đang giao; xác nhận thanh toán; lọc theo mã và ngày; chỉ hiện bước hợp lệ; trang in) · `Unit/Enums/OrderStatusTest`.
**Vấn đáp:** [câu 15, 18](07-cau-hoi-van-dap.md).

---

<a id="luong-18"></a>
## Luồng 18. Khóa tài khoản khách ★

**Mục tiêu:** quản trị viên bấm khóa thì khách đang đăng nhập bị đăng xuất ngay ở lần bấm tiếp theo, kể cả khi đang dùng "Ghi nhớ đăng nhập", và không đăng nhập lại được.

```mermaid
sequenceDiagram
    actor A as Quản trị viên
    actor K as Khách đang đăng nhập
    participant U as Admin UserController
    participant M as EnsureUserIsActive
    participant L as LoginRequest
    participant DB as MySQL
    A->>U: PATCH /admin/users/{id}/toggle
    U->>U: Là quản trị viên thì từ chối
    U->>DB: UPDATE users SET is_active = 0
    K->>M: Request kế tiếp, trang bất kỳ
    M->>DB: Đọc lại user của phiên, thấy is_active = 0
    M->>M: Auth::logout, xóa session, đổi CSRF token
    alt Request gọi bằng fetch
        M-->>K: 401 JSON kèm câu tài khoản đã bị khóa
    else Trang thường
        M-->>K: Chuyển tới /dang-nhap kèm thông báo
    end
    K->>L: Thử đăng nhập lại
    L-->>K: Đúng mật khẩu nhưng tài khoản bị khóa, báo lỗi
```

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `GET /admin/users` · `Admin\UserController::index` | Chỉ liệt kê khách hàng (`User::customers()`); số đơn bằng `withCount`, tổng chi tiêu các đơn hoàn thành bằng `withSum`; tìm theo họ tên, email, số điện thoại; lọc đang hoạt động hoặc đã khóa | TV4 |
| 2 | `GET /admin/users/{user}` · `show()` | Lịch sử mua 10 đơn mỗi trang, số đơn theo từng trạng thái (một câu `GROUP BY`), tổng chi tiêu | TV4 |
| 3 | `admin/users/_toggle.blade.php` | Form `PATCH` có `data-confirm` nói rõ hậu quả "Khách sẽ bị đăng xuất và không đăng nhập lại được." | TV4 |
| 4 | `PATCH /admin/users/{user}/toggle` · `toggle()` | Từ chối khóa tài khoản quản trị viên (tránh tự khóa mình); đảo `is_active` bằng gán trực tiếp vì cột này không nằm trong `$fillable` | TV4 |
| 5 | `bootstrap/app.php` | `$middleware->web(append: [EnsureUserIsActive::class])`: middleware chạy ở **mọi** request của nhóm web, sau khi session đã khởi động | TV1 |
| 6 | `EnsureUserIsActive::handle()` | Mỗi request Laravel đọc lại user từ CSDL. User bị khóa: `Auth::logout()`, xóa session, tạo CSRF token mới; request `fetch` nhận JSON 401, trang thường chuyển về `/dang-nhap` kèm câu `__('auth.inactive')` trong `lang/vi/auth.php` | TV1 |
| 7 | `LoginRequest::authenticate()` | Đăng nhập lại: `Auth::attempt()` đúng mật khẩu nhưng `is_active = false` thì đăng xuất ngay và báo lỗi dưới ô email | TV1 |
| 8 | `app.js` · `Bloomie.errorMessage()` | Với JSON 401, ưu tiên câu tiếng Việt server gửi kèm nên toast hiện đúng "Tài khoản của bạn đã bị khóa..." | TV1 |

**Test:** `Admin/UserControllerTest` (khóa, mở khóa, không khóa được quản trị viên, tìm theo số điện thoại, chỉ liệt kê khách, lịch sử mua) · `Middleware/EnsureUserIsActiveTest` (trang thường và API) · `Auth/LoginControllerTest::test_locked_account_cannot_log_in`.
**Vấn đáp:** [câu 4, 20](07-cau-hoi-van-dap.md).

---

<a id="luong-19"></a>
## Luồng 19. Xử lý lỗi và thông báo

Mọi lỗi đi theo **một quy tắc** đặt trong `bootstrap/app.php`: request tới `/api/*` hoặc có header `Accept: application/json` (mọi lời gọi `Bloomie.fetchJson()`) nhận lỗi dạng JSON để JS hiện toast; request thường nhận trang lỗi thiết kế riêng.

| Tình huống | Trang thường | Request gọi bằng fetch | Nơi phát sinh |
|---|---|---|---|
| Dữ liệu sai (422) | Quay lại form kèm `$errors` và giá trị cũ; `<x-input>` hiện lỗi dưới từng ô | JSON `{message, errors}`; `Bloomie.errorMessage()` lấy lỗi đầu tiên | Form Request, `ValidationException` trong Service |
| Chưa đăng nhập (401) | Chuyển tới `/dang-nhap`, ghi nhớ trang định vào | JSON 401; `wishlist.js` chuyển sang đăng nhập kèm `?redirect=` | Middleware `auth`, `redirectGuestsTo()` |
| Không có quyền (403) | `errors/403`: hiện lý do truyền vào `abort(403, '...')`, câu mặc định tiếng Anh thì thay bằng câu tiếng Việt | JSON 403 | `EnsureUserIsAdmin`, policy qua `->can(...)` |
| Không tìm thấy (404) | `errors/404` | JSON 404 | Route model binding, `abort_unless($product->is_active, 404)` |
| Form hết hạn (419) | `errors/419` có nút quay lại trang trước | JSON 419, toast nhắc tải lại trang | Thiếu hoặc sai CSRF token |
| Gửi quá nhiều (429) | `errors/429` đọc header `Retry-After` để nói số giây phải chờ | JSON 429 | Middleware `throttle` |
| Lỗi server (500) | `errors/500`, chỉ khi `APP_DEBUG=false`; lúc phát triển Laravel hiện trang báo lỗi chi tiết | JSON 500 | Lỗi chưa lường trước |

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `errors/layout.blade.php` | Khung chung của 5 trang lỗi. **Không** kế thừa `layouts.app` vì layout đó truy vấn CSDL (menu, giỏ): trang 500 phải hiện được cả khi CSDL đang hỏng | TV1 |
| 2 | Controller · `->with('success', '...')` | Thông báo một lần (flash) lưu trong session cho request kế tiếp; ngoài `success` còn có `error`, `warning`, `info` | Cả nhóm |
| 3 | `partials/toasts.blade.php` | In các flash message vào thẻ `<script type="application/json" id="flash-messages">` bằng `@json()` (mã hóa an toàn, chống XSS) | TV1 |
| 4 | `public/js/app.js` · `Bloomie.toast()` | Đọc `#flash-messages` khi tải trang và hiện toast tự tắt; các file JS khác gọi `Bloomie.toast()` khi có kết quả từ API | TV1 |
| 5 | `routes/web.php` · `error-preview` | `/xem-trang-loi/{403,404,419,429,500}` để xem và chụp từng trang lỗi, chỉ có khi `APP_ENV=local` | TV1 |

**Test:** `ErrorPagesTest` (404 có thương hiệu, 403 hiện lý do khi khách vào `/admin`, lỗi API trả JSON) · `Client/ContactControllerTest::test_sixth_message_within_a_minute_is_rejected_with_429`.
**Vấn đáp:** [câu 4](07-cau-hoi-van-dap.md).

---

<a id="luong-20"></a>
## Luồng 20. Dữ liệu mẫu: `php artisan migrate:fresh --seed`

**Mục tiêu:** mọi máy trong nhóm có **cùng** một bộ dữ liệu mà không phải gửi file `.sql` cho nhau.

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `database/migrations/*` | `migrate:fresh` xóa mọi bảng rồi chạy migration theo thứ tự tên file: 3 file mặc định của Laravel (users, cache, jobs) rồi 10 file bảng nghiệp vụ. Cột và khóa ngoại từng bảng xem ở [`docs/01`](01-giai-doan-1-csdl.md) | TV1 |
| 2 | `DatabaseSeeder::run()` | `fake()->seed(20261014)`: cố định hạt giống ngẫu nhiên nên máy nào cũng ra cùng khách, tồn kho, đơn, đánh giá (chỉ ngày giờ dịch theo ngày chạy lệnh). Gọi 8 seeder theo thứ tự bảng được tham chiếu trước. Không dùng trait `WithoutModelEvents` vì `Category` và `Product` cần sự kiện lưu để tự sinh slug | TV1 |
| 3 | `UserSeeder` | Tài khoản quản trị `admin@bloomie.test`, khách demo `khach@bloomie.test` (mật khẩu đều là `12345678`) và một số khách ngẫu nhiên | TV1 |
| 4 | `CategorySeeder`, `ProductSeeder` | Danh mục 2 cấp; danh sách sản phẩm viết tay trong hằng `CATALOG` của `ProductSeeder`, biến thể là các tổ hợp size và màu, SKU dạng `BL001-M-HONGPHAN`. Ảnh chọn bằng `Support/SeedImage`: có ảnh thật trong `public/images/seed` thì dùng, không có thì dùng ảnh picsum | TV1 |
| 5 | `CouponSeeder` | Các mã `BLOOMIE10`, `FREESHIP`, `SUMMER50K` | TV1 |
| 6 | `OrderSeeder` | Khách demo có đơn đủ mọi trạng thái để trình diễn; vài đơn trong 5 ngày gần đây chờ xử lý; đơn cũ rải đều 6 tháng cho biểu đồ doanh thu; phí giao hàng tính cùng quy tắc với `OrderService`; cuối cùng đặt `used_count` của mỗi mã bằng số đơn không bị hủy có dùng mã | TV1 |
| 7 | `ReviewSeeder`, `WishlistSeeder`, `ContactSeeder` | Đánh giá chỉ tạo cho sản phẩm thuộc đơn hoàn thành (đúng quy tắc của `ReviewPolicy`), chừa một đơn của khách demo để còn viết thử được; khách demo có sẵn vài sản phẩm yêu thích; vài tin liên hệ chưa đọc | TV1 |
| 8 | `database/factories/*` | Seeder và test dùng chung các factory, VD `User::factory()->admin()`, `Product::factory()->onSale()` | TV1 |

**Test:** `SeedDataPagesTest` chạy toàn bộ seeder rồi mở mọi trang khách và quản trị: trang nào quên nạp sẵn quan hệ sẽ lộ lỗi ngay.
**Vấn đáp:** [câu 1](07-cau-hoi-van-dap.md).

---

<a id="luong-21"></a>
## Luồng 21. Kiểm thử tự động

| Bước | File · hàm | Làm gì | TV |
|---|---|---|---|
| 1 | `php artisan test --compact` › `phpunit.xml` | Test chạy trên SQLite trong bộ nhớ (`DB_CONNECTION=sqlite`, `DB_DATABASE=:memory:`), session và cache dạng mảng, băm mật khẩu nhẹ (`BCRYPT_ROUNDS=4`) cho nhanh. Ba biến `APP_CONFIG_CACHE`, `APP_ROUTES_CACHE`, `APP_EVENTS_CACHE` trỏ tới file không tồn tại: nếu test đọc cấu hình đã cache thì sẽ dùng MySQL thật và xóa sạch dữ liệu | TV1 |
| 2 | `tests/TestCase.php` + trait `LazilyRefreshDatabase` | Tạo bảng một lần cho cả lượt chạy, mỗi test chạy trong transaction rồi hoàn tác, nên các test không ảnh hưởng nhau | TV1 |
| 3 | Mẫu một test | Factory tạo dữ liệu › `actingAs($user)` › gửi request › kiểm tra mã trả về, nội dung trang hoặc JSON, rồi `assertDatabaseHas` | Cả nhóm |
| 4 | `tests/Feature/Http/Controllers/{Client,Admin,Auth}` | Mỗi controller một file test cùng tên, đặt theo đúng cấu trúc thư mục của `app/Http/Controllers` | Theo controller |
| 5 | `tests/Feature/Services`, `Policies`, `Http/Middleware`, `tests/Unit` | Test riêng phần nghiệp vụ, phân quyền, middleware, enum `OrderStatus` và các helper | Theo file |
| 6 | `QueryCountTest`, `SeedDataPagesTest`, `ErrorPagesTest` | Chặn lỗi N+1 (số câu SQL của trang không đổi khi dữ liệu nhiều lên), mở mọi trang với dữ liệu mẫu, trang lỗi | TV1, TV4 |
| 7 | `#[Group('de-bai')]` | Đánh dấu các test chứng minh yêu cầu của đề bài; chạy riêng bằng `php artisan test --group=de-bai` | Cả nhóm |

**Giới hạn cần nói rõ khi vấn đáp:** SQLite không có khóa dòng nên `lockForUpdate()` của [Luồng 7](#luong-7) được kiểm thủ công bằng 2 tiến trình trên MySQL ([`docs/04`](04-giai-doan-4-mua-hang.md), mục 8). JavaScript không có test tự động, được kiểm thủ công trên Chrome ([`docs/06`](06-giai-doan-6-hoan-thien.md)).

Lệnh hay dùng:

```bash
php artisan test --compact                                   # chạy tất cả
php artisan test --compact --group=de-bai                    # các test đúng yêu cầu đề bài
php artisan test --compact tests/Feature/Http/Controllers/Client/CheckoutControllerTest.php
php artisan test --compact --filter=test_places_order_decrements_stock_and_clears_cart
```
