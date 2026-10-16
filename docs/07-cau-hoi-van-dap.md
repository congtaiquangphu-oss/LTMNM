# 20 câu hỏi vấn đáp dự kiến

> Mỗi thành viên 5 câu thuộc mảng mình phụ trách. Mỗi câu có: gợi ý trả lời (nói trong khoảng 1 phút), chỗ mở code để
> chỉ cho giảng viên, và một câu hỏi nối tiếp hay gặp. Tập trả lời bằng lời của mình, vừa nói vừa mở đúng file.
> Vị trí dòng code đúng với mã nguồn lúc bàn giao; sau này sửa code thì dò lại bằng chức năng tìm kiếm của VS Code.

## TV1 · Nền tảng và bảo mật

### Câu 1. Vì sao nhóm đồng bộ CSDL bằng migration và seeder thay vì gửi file `.sql` cho nhau?

**Gợi ý trả lời:** Migration là code mô tả cấu trúc bảng, nằm trong Git nên ai kéo code về cũng có đúng cấu trúc mới nhất, xem được ai sửa gì. Chỉ cần `php artisan migrate:fresh --seed` là dựng lại toàn bộ bảng và dữ liệu mẫu. Seeder gọi `fake()->seed(20261014)` nên lần nào chạy cũng ra cùng sản phẩm, cùng đơn, cùng tồn kho, cả 4 máy giống hệt nhau. Gửi file `.sql` qua lại dễ lệch phiên bản, ghi đè dữ liệu của nhau và không review được.

**Chỉ vào code:** thư mục `database/migrations` (13 file) · `database/seeders/DatabaseSeeder.php:20`.

**Hỏi thêm: khóa ngoại chọn cascade, restrict, set null theo nguyên tắc nào?** Ảnh, biến thể đi theo sản phẩm nên `cascade`. Danh mục còn sản phẩm hoặc còn danh mục con thì `restrict`, không cho xóa. `order_items.product_variant_id` dùng `set null`: xóa biến thể mà đơn cũ vẫn còn, nhờ dòng đơn đã lưu sẵn tên, size, màu, giá. `orders.user_id` dùng `restrict` để không mất lịch sử mua hàng.

### Câu 2. Session fixation là gì, dự án chống thế nào?

**Gợi ý trả lời:** Kẻ xấu cài sẵn một session ID cho nạn nhân (ví dụ gửi link có kèm ID). Nạn nhân đăng nhập bằng đúng ID đó thì kẻ xấu dùng chung phiên đã đăng nhập. Cách chống là cấp session ID mới ngay sau khi đăng nhập thành công: `$request->session()->regenerate()`. Laravel 13 cũng tự làm việc này bên trong `Auth::attempt()`; nhóm vẫn gọi tường minh vì đề bài yêu cầu và để người đọc thấy rõ biện pháp. Khi đăng xuất thì `invalidate()` xóa sạch dữ liệu phiên và `regenerateToken()` cấp CSRF token mới.

**Chỉ vào code:** `app/Http/Controllers/Auth/LoginController.php:40` (regenerate), dòng 55 tới 56 (đăng xuất). Test chứng minh: `test_login_issues_new_session_id_and_csrf_token` trong `tests/Feature/Http/Controllers/Auth/LoginControllerTest.php`.

**Hỏi thêm: vì sao đăng xuất dùng POST chứ không dùng link?** Link GET có thể bị trang web khác gọi lén bằng một thẻ `<img src="/dang-xuat">`. Form POST bắt buộc có CSRF token nên trang khác không giả được.

### Câu 3. Giới hạn đăng nhập sai 5 lần mỗi phút làm thế nào? Sao không dùng middleware `throttle`?

**Gợi ý trả lời:** `LoginRequest` dùng `RateLimiter` của Laravel. Mỗi lần sai mật khẩu thì tăng bộ đếm 60 giây; đủ 5 lần thì lần sau bị chặn, báo "thử lại sau N giây" ngay dưới ô email; đăng nhập đúng thì xóa bộ đếm. Khóa đếm ghép email với IP. Không dùng `throttle` trên route vì nó đếm cả lần đăng nhập đúng và trả về trang lỗi 429, còn cách này chỉ đếm lần sai và báo lỗi ngay trong form.

**Chỉ vào code:** `app/Http/Requests/Auth/LoginRequest.php:19` (5 lần), `:47` hàm `authenticate()`, `:99` hàm `throttleKey()`. Test: `test_sixth_attempt_within_a_minute_is_blocked_even_with_correct_password`.

**Hỏi thêm: sao ghép email với IP mà không chỉ đếm theo IP?** Nhiều người dùng chung một mạng (ký túc xá, quán cà phê) có chung IP; đếm theo IP thì một người gõ sai làm cả phòng bị khóa. Ghép email với IP thì chỉ chặn việc dò mật khẩu của đúng một tài khoản từ đúng một máy.

### Câu 4. Middleware `admin` và `OrderPolicy` khác nhau thế nào?

**Gợi ý trả lời:** Middleware chặn theo **vai trò** cho cả một nhóm route: mọi route `/admin` đi qua `auth` (đã đăng nhập chưa) rồi `admin` (có phải quản trị viên không), khách hàng vào thì nhận 403. Policy kiểm tra quyền trên **từng bản ghi**: khách chỉ xem được đơn của chính mình và chỉ tự hủy khi đơn còn "Chờ xác nhận". Đổi mã đơn trên URL thành đơn của người khác thì nhận 403. Ngoài ra `EnsureUserIsActive` gắn vào cả nhóm web để đăng xuất ngay tài khoản bị khóa.

**Chỉ vào code:** `bootstrap/app.php:20` (đăng ký alias) và `:27` (gắn vào nhóm web) · `app/Http/Middleware/EnsureUserIsAdmin.php:17` · `app/Policies/OrderPolicy.php:22` và `:31` · route `->can('view', 'order')` trong `routes/web.php`.

**Hỏi thêm: 401 khác 403 ở đâu?** 401 là chưa xác thực, chưa biết bạn là ai. 403 là đã biết bạn là ai nhưng bạn không có quyền.

### Câu 5. Mass assignment là gì? Dự án chặn XSS, SQL injection ra sao?

**Gợi ý trả lời:** Mass assignment là gán hàng loạt dữ liệu từ form vào model; nếu không giới hạn, người dùng sửa HTML gửi thêm `role=admin` là thành quản trị viên. Dự án chặn 2 lớp: Form Request chỉ trả về các trường khai báo trong `rules()` qua `validated()`, và model khai báo `$fillable` rõ ràng. Các cột trạng thái như `role`, `is_active`, `status`, `is_paid` cố ý không nằm trong `$fillable`, chỉ gán trực tiếp trong code. XSS: Blade `{{ }}` tự escape ký tự HTML. SQL injection: Eloquent và Query Builder dùng prepared statement, chỗ viết SQL thô cũng truyền tham số bằng dấu `?`.

**Chỉ vào code:** `app/Models/User.php:28` · `app/Http/Requests/Auth/RegisterRequest.php:25`. Test: `test_ignores_role_sent_by_a_modified_form`, `test_ignores_prices_and_status_sent_by_the_browser`, `test_order_detail_escapes_customer_note`.

**Hỏi thêm: CSRF bảo vệ thế nào với các request gọi bằng `fetch`?** Layout in CSRF token vào thẻ `<meta name="csrf-token">`, JS đọc ra gửi kèm header `X-CSRF-TOKEN` ở mọi request POST, PATCH, DELETE.

## TV2 · Giao diện và trải nghiệm khách

### Câu 6. Lọc sản phẩm bằng AJAX hoạt động thế nào? Vì sao F5 vẫn giữ bộ lọc?

**Gợi ý trả lời:** Khách đổi bộ lọc thì `filters.js` gọi `fetch` tới `/api/san-pham/loc` kèm các tham số. Controller dùng chung `ProductCatalogService::paginate()` với trang danh sách thường, trả JSON gồm HTML lưới sản phẩm dựng sẵn bằng Blade, tổng số và tiêu đề. JS thay lưới mới, rồi gọi `history.pushState` cập nhật URL, nên F5, gửi link cho bạn hay bấm Back đều giữ đúng bộ lọc. Trong lúc chờ hiện khung xương màu hồng thay vì vòng xoay. Giá trị lạ trên URL bị bỏ qua thay vì báo lỗi, để không bị lặp chuyển hướng.

**Chỉ vào code:** `public/js/filters.js` · `app/Http/Controllers/Client/ProductController.php:55` · `app/Services/ProductCatalogService.php:56` · `app/Http/Requests/Client/ProductFilterRequest.php`.

**Hỏi thêm: sao API trả HTML mà không trả JSON từng sản phẩm?** Thẻ sản phẩm chỉ có một bản mẫu là component `<x-product-card>`. Nếu trả JSON thì JS phải dựng lại thẻ bằng tay, dễ lệch với giao diện lúc tải trang.

### Câu 7. Vì sao trạng thái ẩn của hiệu ứng do JavaScript thêm class `js-motion` chứ không viết `opacity: 0` trong CSS?

**Gợi ý trả lời:** Nếu CSS ẩn sẵn các phần tử chờ hiệu ứng "hiện dần" mà CDN GSAP bị lỗi hoặc máy tắt JavaScript, trang sẽ trắng trơn. Dự án để một đoạn script nhỏ trong `<head>` thêm class `js-motion` vào thẻ `<html>`, CSS chỉ ẩn phần tử khi có class này. Sau 3 giây mà thư viện hiệu ứng chưa chạy thì class tự bị gỡ, nội dung hiện đầy đủ. Mọi hiệu ứng chỉ đổi `transform` và `opacity`, vì trình duyệt xử lý 2 thuộc tính này trên GPU, không phải tính lại bố cục trang, nên giữ được 60 khung hình mỗi giây.

**Chỉ vào code:** `resources/views/partials/motion-boot.blade.php` (dòng 13 tới 24) · `public/js/motion.js`.

**Hỏi thêm: chuyển trang có hiệu ứng làm thế nào?** CSS View Transitions `@view-transition { navigation: auto; }`. Trình duyệt không hỗ trợ thì chuyển trang bình thường, không lỗi.

### Câu 8. Trang web tôn trọng chế độ "Giảm chuyển động" (`prefers-reduced-motion`) ra sao?

**Gợi ý trả lời:** Người dễ say chuyển động bật tùy chọn này trong hệ điều hành. Dự án đọc nó ở cả CSS lẫn JavaScript. CSS dùng `@media (prefers-reduced-motion: reduce)` để tắt chữ chạy, Ken Burns ảnh hero, nhấp nháy hotspot, khung xương, hiệu ứng chuyển trang. JavaScript dùng `matchMedia`: không bật cuộn mượt Lenis, không parallax, không ghim lookbook, không preloader, không cho ảnh bay vào giỏ; hiệu ứng "hiện dần" chỉ còn mờ dần, không dịch chuyển. Giai đoạn 6 đã kiểm bằng Chrome giả lập: mọi nội dung vẫn hiện đủ, drawer giỏ hàng vẫn mở.

**Chỉ vào code:** `public/js/motion.js:191` (Lenis), `:218` (hiện dần), `:296` (parallax) · `public/js/home.js:105` (chỉ ghim khi màn hình lớn và không giảm chuyển động) · `public/css/app.css`, mục 19 ở cuối file.

**Hỏi thêm: tự kiểm tra thế nào?** Chrome DevTools › Rendering › `prefers-reduced-motion: reduce`, hoặc Windows › Cài đặt › Trợ năng › Hiệu ứng hình ảnh › tắt "Hiệu ứng hoạt ảnh".

### Câu 9. Khách gõ không dấu "dam lua" sao vẫn ra "Đầm lụa"?

**Gợi ý trả lời:** Bảng dùng collation `utf8mb4_unicode_ci`, so sánh không phân biệt dấu nên "lua" khớp "lụa". Nhưng collation này coi "d" và "đ" là 2 chữ khác nhau. Hàm `keywordVariants()` tạo thêm các cách viết đổi "d" thành "đ" cho tối đa 3 chữ "d" đầu tiên, tức nhiều nhất 8 cách viết, rồi ghép thành các điều kiện `LIKE` nối bằng `OR`. Ký tự `%` và `_` khách gõ được thoát trước, nên gõ "50%" là tìm đúng chuỗi "50%". Gợi ý tìm kiếm xếp tên **bắt đầu** bằng từ khóa lên trước tên chỉ **chứa** từ khóa.

**Chỉ vào code:** `app/Services/ProductCatalogService.php:398` (`nameContains`), `:415` (`keywordVariants`), `:447` (`escapeLike`).

**Hỏi thêm: sao không đổi collation sang `utf8mb4_0900_ai_ci` cho gọn?** MariaDB, bản mà một số máy Laragon và XAMPP dùng, không có collation này, máy thành viên khác sẽ lỗi khi chạy migrate. Cách tạo biến thể từ khóa chạy được trên cả MySQL lẫn MariaDB (xem `docs/03`, mục "Gõ không dấu").

### Câu 10. Giao diện responsive và thân thiện điện thoại được bảo đảm thế nào?

**Gợi ý trả lời:** CSS viết mobile-first: viết cho màn hình nhỏ trước, `@media (min-width)` mở rộng dần; lưới sản phẩm 2, 3, 4 cột theo màn hình; ảnh có sẵn `width`, `height` để không giật bố cục, `loading="lazy"` trừ ảnh hero. Giai đoạn 6 nhóm rà 34 trang ở khổ 375px có giả lập màn hình cảm ứng, sửa 5 trang bị tràn ngang. Nguyên nhân chung là khung lưới CSS không khai báo cột nên cột nở theo bảng hoặc hàng nút bên trong; sửa bằng `grid-template-columns: minmax(0, 1fr)`. Vùng bấm tối thiểu 44px đặt trong `@media (pointer: coarse)`, tức chỉ áp dụng cho màn hình bấm bằng ngón tay.

**Chỉ vào code:** `public/css/app.css`, mục 35 "Rà soát điện thoại" · `resources/views/components/product-card.blade.php:28`. Kết quả: `docs/06-giai-doan-6-hoan-thien.md`, mục 4.

**Hỏi thêm: vì sao `minmax(0, 1fr)` chứ không phải `1fr`?** `1fr` có bề rộng tối thiểu là `auto`, tức bằng nội dung rộng nhất bên trong. `minmax(0, 1fr)` cho phép cột co lại, nội dung dài tự xuống dòng hoặc tự cuộn trong khung.

## TV3 · Nghiệp vụ mua hàng

### Câu 11. Vì sao giỏ hàng chỉ lưu `id biến thể => số lượng` trong session mà không lưu giá?

**Gợi ý trả lời:** Dữ liệu gửi từ trình duyệt hay lưu trong phiên đều có thể cũ hoặc bị sửa, nên không bao giờ tin giá ở đó. Mỗi lần hiển thị, `CartService::summary()` đọc lại giá và tồn kho từ CSDL, chỉ tốn 2 truy vấn nhờ `with('product')`. Món đã ngừng bán hoặc hết hàng tự bị bỏ khỏi giỏ, số lượng vượt tồn kho tự giảm xuống, và khách thấy câu giải thích vì sao giỏ thay đổi. Mỗi dòng tối đa 10 chiếc. Phí giao hàng tính trên tiền **sau** giảm giá: từ 499.000₫ miễn phí, dưới mức đó 30.000₫.

**Chỉ vào code:** `app/Services/CartService.php:38` (`items`), `:72` (`add`), `:151` (`shippingFeeFor`), `:174` (`summary`).

**Hỏi thêm: khách bấm thêm 2 sản phẩm thật nhanh thì sao?** Route thêm, sửa, xóa giỏ có `->block()`: Laravel khóa session nên 2 request chạy lần lượt, request sau đọc giỏ đã có món trước, không ghi đè làm mất món.

### Câu 12. Hai khách cùng đặt món cuối cùng thì xử lý thế nào?

**Gợi ý trả lời:** `OrderService::place()` chạy trong `DB::transaction()`. Bước đầu là `SELECT ... FOR UPDATE` các biến thể trong giỏ, sắp theo id: khách đến sau phải **chờ** ở câu lệnh này tới khi khách trước commit, rồi mới đọc được tồn kho đã bị trừ và nhận thông báo "vừa hết hàng". Mã giảm giá cũng được khóa dòng như vậy. Khóa theo thứ tự id để 2 giỏ chéo nhau không chờ nhau mãi (deadlock); nếu MySQL vẫn báo deadlock thì `attempts: 3` cho Laravel chạy lại transaction. Nhóm kiểm chứng trên MySQL thật bằng 2 tiến trình: tiến trình sau chờ 3,9 giây rồi bị từ chối, tồn kho cuối bằng 0, không âm.

**Chỉ vào code:** `app/Services/OrderService.php:35` (`place`), `:55` (`lockForUpdate`), `:90` (`attempts: 3`), `:270` (khóa mã giảm giá).

**Hỏi thêm: test PHPUnit có kiểm được khóa dòng không?** Không, test chạy SQLite trong bộ nhớ, SQLite không có khóa dòng. Vì vậy phần này được kiểm thủ công trên MySQL với 2 tiến trình chạy song song, kết quả ghi ở `docs/04`, mục 8.

### Câu 13. Mã giảm giá được kiểm tra những gì, theo thứ tự nào?

**Gợi ý trả lời:** `CouponService::problemWith()` kiểm tra 6 điều theo thứ tự: mã có tồn tại không, còn bật không, đã tới ngày bắt đầu chưa, đã hết hạn chưa, còn lượt dùng không, đơn đủ giá trị tối thiểu chưa. Mỗi lỗi một câu tiếng Việt cụ thể, ví dụ "Đơn hàng cần tối thiểu 300.000₫ để dùng mã này, bạn mua thêm 50.000₫ nhé." Mã phần trăm có mức giảm tối đa, mã giảm cố định không vượt quá tiền hàng. Khi bấm Đặt hàng, mã được khóa dòng và kiểm tra lại, vì có thể vừa hết lượt trong lúc khách đang điền form. Route áp mã giới hạn 10 lần mỗi phút để chặn việc dò mã.

**Chỉ vào code:** `app/Services/CouponService.php:48` (`ensureUsable`) và hàm `problemWith()` ngay bên dưới · `routes/web.php`, dòng `throttle:10,1`.

**Hỏi thêm: ví dụ mã BLOOMIE10 với giỏ 1.839.000₫?** 10% là 183.900₫ nhưng trần 100.000₫, nên giảm 100.000₫; còn 1.739.000₫, trên 499.000₫ nên miễn phí giao hàng.

### Câu 14. Vì sao `order_items` lưu lại tên, size, màu, giá của sản phẩm?

**Gợi ý trả lời:** Đó là ảnh chụp (snapshot) tại thời điểm đặt. Sau này quản trị đổi giá, đổi tên hay xóa biến thể thì hóa đơn cũ vẫn đúng như lúc khách mua. Khóa ngoại `product_variant_id` để `nullOnDelete`: biến thể bị xóa thì cột này về `NULL` nhưng dòng đơn vẫn hiển thị đủ nhờ dữ liệu đã chụp. Mọi số tiền (tạm tính, giảm giá, phí giao hàng, tổng) do server tự tính lại; giá trình duyệt gửi lên bị bỏ qua.

**Chỉ vào code:** `database/migrations/2026_10_14_000008_create_order_items_table.php:20` · `app/Services/OrderService.php`, hàm `buildLines()`. Test: `test_ignores_prices_and_status_sent_by_the_browser`.

**Hỏi thêm: xóa sản phẩm đã có trong đơn thì sao?** Biến thể bị xóa theo sản phẩm, `order_items.product_variant_id` về `NULL`, đơn và hóa đơn cũ vẫn xem được. Test: `test_deleting_product_removes_uploaded_files_and_keeps_order_history`.

### Câu 15. VietQR hoạt động thế nào? Hủy đơn hoàn kho ra sao?

**Gợi ý trả lời:** `VietQrService` ghép đường dẫn ảnh của dịch vụ img.vietqr.io gồm mã ngân hàng, số tài khoản lấy từ `.env`, số tiền và nội dung là mã đơn. Khách mở app ngân hàng quét là số tiền, nội dung đã điền sẵn; quản trị đối chiếu sao kê rồi bấm "Đánh dấu đã thanh toán", mã QR tự ẩn ở trang của khách. Hủy đơn: `OrderPolicy` chỉ cho chủ đơn hủy khi đơn còn "Chờ xác nhận". `OrderService::cancel()` chạy trong transaction, khóa đơn, cộng lại tồn kho từng dòng, trả lại 1 lượt dùng mã giảm giá và lưu lý do hủy.

**Chỉ vào code:** `app/Services/VietQrService.php` · `app/Services/OrderService.php:105` (`cancel`), `:131` (hoàn kho), `:137` (trả lượt mã). Test: `test_cancelling_pending_order_restores_stock_and_coupon_usage` (nhóm `de-bai`).

**Hỏi thêm: sao không tích hợp cổng thanh toán tự xác nhận?** Cổng thanh toán cần đăng ký doanh nghiệp và tài khoản thật; trong phạm vi đồ án dùng VietQR với xác nhận thủ công, đây là hướng phát triển ghi ở chương 5.

## TV4 · Quản trị và thống kê

### Câu 16. Biểu đồ doanh thu 6 tháng lấy số liệu bằng truy vấn nào?

**Gợi ý trả lời:** Câu SQL tương đương: `SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, SUM(total) AS revenue FROM orders WHERE status = 'completed' AND created_at >= <đầu tháng thứ 6> GROUP BY month`. Viết bằng Query Builder, kèm câu SQL thuần trong comment. Chỉ tính đơn **hoàn thành**. Tháng không có đơn vẫn hiện với giá trị 0 nhờ vòng lặp điền đủ 6 tháng. Hàm định dạng tháng đổi theo loại CSDL: MySQL dùng `DATE_FORMAT`, SQLite của PHPUnit dùng `strftime`.

**Chỉ vào code:** `app/Services/DashboardService.php:61` (SQL trong comment), `:68` (`revenueByMonth`), `:220` (`monthExpression`).

**Hỏi thêm: thẻ "doanh thu tháng này so với tháng trước" tính thế nào?** So **cùng kỳ**: từ ngày 1 tới hôm nay của tháng này so với từ ngày 1 tới cùng ngày, cùng giờ của tháng trước. Nếu đem nửa tháng này so với cả tháng trước thì tháng nào cũng như đang giảm một nửa.

### Câu 17. Sản phẩm nằm ở danh mục con, biểu đồ tròn gom vào danh mục cha bằng cách nào?

**Gợi ý trả lời:** Truy vấn nối `order_items`, `product_variants`, `products`, `categories`, rồi `LEFT JOIN categories AS parents ON categories.parent_id = parents.id`, tức nối bảng danh mục lần thứ hai với bí danh `parents`. `COALESCE(parents.name, categories.name)` lấy tên danh mục cha nếu có, không có thì lấy chính nó, rồi `GROUP BY` theo giá trị đó. Doanh thu tính trên thành tiền từng dòng (giá nhân số lượng) của đơn hoàn thành.

**Chỉ vào code:** `app/Services/DashboardService.php:94` tới `:123` (`revenueByCategory`).

**Hỏi thêm: vì sao `LEFT JOIN` mà không phải `JOIN`?** Danh mục gốc không có cha; dùng `JOIN` thường thì sản phẩm thuộc danh mục gốc sẽ bị loại khỏi kết quả.

### Câu 18. Đổi trạng thái đơn được kiểm tra ở đâu? Ẩn nút trên giao diện chưa đủ sao?

**Gợi ý trả lời:** Luồng được định nghĩa một chỗ trong enum `OrderStatus`: chờ xác nhận › đã xác nhận › đang giao › hoàn thành; chỉ hủy được khi chưa giao. Giao diện chỉ hiện nút hợp lệ, nhưng ai đó sửa HTML hoặc gửi request bằng công cụ vẫn gửi được trạng thái sai, nên server luôn kiểm tra lại: `OrderService::changeStatus()` khóa dòng đơn rồi gọi `canTransitionTo()`, sai luồng thì báo lỗi, không lưu. Đơn chuyển sang hoàn thành thì tự đánh dấu đã thanh toán, vì với đơn COD đó là lúc người giao hàng đã thu tiền; hủy đơn dùng lại `cancel()` của TV3 để hoàn kho.

**Chỉ vào code:** `app/Enums/OrderStatus.php:72` (`nextStatuses`), `:87` (`canTransitionTo`) · `app/Services/OrderService.php:153` (`changeStatus`) · `app/Http/Controllers/Admin/OrderController.php:75`. Test: `test_rejects_skipping_a_step_in_the_flow` (nhóm `de-bai`).

**Hỏi thêm: vì sao khóa dòng đơn khi đổi trạng thái?** Hai quản trị viên cùng bấm trên một đơn thì người sau phải chờ người trước xong, rồi kiểm tra luồng trên trạng thái mới nhất, tránh hủy 2 lần làm cộng kho 2 lần.

### Câu 19. Tải ảnh sản phẩm lên thế nào cho an toàn?

**Gợi ý trả lời:** `ProductRequest` kiểm tra mỗi ảnh: phải là ảnh, đúng loại jpg, jpeg, png, webp theo **nội dung thật** của file chứ không theo đuôi tên, tối đa 2MB, mỗi lần tối đa 8 ảnh. `ImageUploadService` lưu bằng `$file->store('products', 'public')`: Laravel tự đặt tên ngẫu nhiên 40 ký tự, không dùng tên gốc, nên không bị chèn `../` hay đuôi `.php` giả làm ảnh. File nằm trong `storage/app/public`, hiển thị qua liên kết tạo bởi `php artisan storage:link`. File được lưu trước khi mở transaction; transaction lỗi thì xóa luôn các file vừa lưu. Xóa sản phẩm thì xóa file, nhưng chỉ xóa file do quản trị tải lên, không đụng ảnh mẫu.

**Chỉ vào code:** `app/Http/Requests/Admin/ProductRequest.php:44` · `app/Services/ImageUploadService.php:25` (`store`), `:43` (`delete`) · `app/Services/ProductAdminService.php:28` tới `:45`.

**Hỏi thêm: SKU tự sinh theo quy tắc nào?** `BL` + id sản phẩm 3 chữ số + size + màu không dấu, ví dụ `BL042-M-HONGPHAN`; SKU phải duy nhất trên toàn cửa hàng.

### Câu 20. Quản trị khóa tài khoản khách thì khách đang đăng nhập bị gì?

**Gợi ý trả lời:** Nút khóa đặt `is_active = false`; trang này không cho khóa tài khoản quản trị, tránh tự khóa mình. Middleware `EnsureUserIsActive` gắn vào cả nhóm web nên chạy ở **mọi** request: thấy tài khoản bị khóa thì đăng xuất, xóa phiên, cấp CSRF token mới. Request thường chuyển về trang đăng nhập kèm thông báo; request gọi bằng `fetch` nhận JSON mã 401 để JavaScript hiện toast. Có hiệu lực cả khi khách đăng nhập bằng "Ghi nhớ đăng nhập". Đăng nhập lại cũng bị chặn với câu "Tài khoản của bạn đã bị khóa".

**Chỉ vào code:** `app/Http/Middleware/EnsureUserIsActive.php:19` tới `:39` · `bootstrap/app.php:27`. Test: `tests/Feature/Http/Middleware/EnsureUserIsActiveTest.php`.

**Hỏi thêm: sao không xóa luôn tài khoản?** Khách đã có đơn; xóa tài khoản làm mất lịch sử mua hàng và doanh thu (khóa ngoại `orders.user_id` để `restrict`). Khóa thì giữ được dữ liệu và mở lại được.

## Ngoài 20 câu: ai trong nhóm cũng nên trả lời được

- **Laravel 12 hay 13?** Máy cài Laravel 13; cấu trúc từ bản 11 (`bootstrap/app.php`, không còn `Kernel.php`) giống hệt bản 12 nên mọi yêu cầu của đề bài vẫn áp dụng.
- **Một request đi qua những bước nào?** `public/index.php` › khởi động ứng dụng › middleware (session, CSRF, khóa tài khoản) › route › Form Request kiểm tra dữ liệu › Controller › Service xử lý nghiệp vụ › Model truy vấn CSDL › View Blade hoặc JSON trả về trình duyệt.
- **Làm sao biết dự án không lỗi?** `php artisan test` chạy 242 test, mất từ 20 giây tới khoảng 1 phút tùy máy; `php artisan test --group=de-bai` chạy riêng 8 test đúng yêu cầu của đề bài.
- **Phần mình làm khó nhất là gì?** Mỗi người chuẩn bị một ví dụ thật: lỗi gặp phải, cách tìm ra, cách sửa (gợi ý: TV1 test đọc nhầm cấu hình đã cache; TV2 lỗi tràn ngang do lưới CSS; TV3 tranh chấp món hàng cuối; TV4 gom doanh thu về danh mục cha).
