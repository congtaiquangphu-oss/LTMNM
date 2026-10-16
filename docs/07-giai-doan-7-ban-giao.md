# Giai đoạn 7 – Bàn giao

> README cho người cài đặt; dàn ý báo cáo Word 5 chương kèm phụ lục; dàn ý 14 slide; kịch bản video demo 4 phút 30 giây;
> mẫu bảng tự đánh giá đóng góp; checklist nộp bài. Câu hỏi vấn đáp nằm ở file riêng [`07-cau-hoi-van-dap.md`](07-cau-hoi-van-dap.md).
> Người tổng hợp: **TV1**. Mỗi thành viên viết phần báo cáo, slide và câu hỏi vấn đáp thuộc mảng của mình.
> Viết tắt trong tài liệu: `docs/04` là file của giai đoạn 4, tức [`docs/04-giai-doan-4-mua-hang.md`](04-giai-doan-4-mua-hang.md); các giai đoạn khác tương tự.

## 1. Danh sách file theo thành viên

| Thành viên | File |
|---|---|
| **TV1** (tạo mới, tổng hợp) | `README.md` (thay README mặc định của Laravel) · `docs/07-giai-doan-7-ban-giao.md` · `docs/07-cau-hoi-van-dap.md` |
| **Cả nhóm** | `docs/screenshots/` (23 ảnh JPEG, tổng khoảng 2,7 MB) dùng chung cho README, báo cáo và slide |
| **TV1, TV2, TV3, TV4** | Mỗi người 5 câu vấn đáp thuộc phần mình trong `docs/07-cau-hoi-van-dap.md` |

Bộ ảnh chụp trên dữ liệu mẫu ở khổ 1440px, riêng ảnh 23 ghép 3 màn hình điện thoại khổ 390px:

| Ảnh | Nội dung | Ảnh | Nội dung |
|---|---|---|---|
| 01 | Trang chủ, hero | 13 | Đặt hàng thành công, VietQR |
| 02 | Danh mục nổi bật | 14 | Đơn hàng của tôi |
| 03 | Hàng mới về | 15 | Chi tiết đơn, timeline |
| 04 | Lookbook có hotspot | 16 | Đăng nhập |
| 05 | Flash sale đếm ngược | 17 | Trang 404 |
| 06 | Tìm kiếm toàn màn hình | 18 | Quản trị: Tổng quan |
| 07 | Danh sách đang lọc | 19 | Quản trị: danh sách sản phẩm |
| 08 | Xem nhanh | 20 | Quản trị: sửa sản phẩm, biến thể |
| 09 | Chi tiết sản phẩm | 21 | Quản trị: chi tiết đơn |
| 10 | Giỏ hàng dạng drawer | 22 | Hóa đơn bản in |
| 11 | Trang giỏ hàng có mã BLOOMIE10 | 23 | Điện thoại: trang chủ, chi tiết, giỏ |
| 12 | Thanh toán | | |

## 2. Sản phẩm bàn giao và checklist nộp bài

| # | Sản phẩm | Nơi đặt | Phụ trách | ☐ |
|---|---|---|---|---|
| 1 | Mã nguồn, nhánh `main` luôn chạy được | GitHub | TV1 | ☐ |
| 2 | README: cài đặt trên Laragon, tài khoản demo, ảnh chụp | `README.md` | TV1 | ☐ |
| 3 | File SQL dự phòng, xuất bằng phpMyAdmin | Thư mục nộp bài | TV1 | ☐ |
| 4 | Báo cáo Word theo mẫu của khoa | Thư mục nộp bài | Cả nhóm, TV1 ghép | ☐ |
| 5 | Slide 12 đến 15 trang, kèm bản PDF dự phòng | Thư mục nộp bài | Cả nhóm | ☐ |
| 6 | Video demo 3 đến 5 phút | Thư mục nộp bài hoặc link YouTube để chế độ không công khai | TV1 dựng, cả nhóm thuyết minh | ☐ |
| 7 | Bảng tự đánh giá đóng góp | Phụ lục B của báo cáo | Cả nhóm | ☐ |

**Xuất file SQL dự phòng (ngay trước khi nộp):**

1. Chạy `php artisan migrate:fresh --seed` để CSDL đúng dữ liệu mẫu, không lẫn đơn chạy thử.
2. Mở phpMyAdmin của Laragon. Nếu Laragon chưa có: Menu › Tools › Quick add › phpMyAdmin.
3. Chọn CSDL `websitethoitrang` › **Xuất** › Phương pháp **Nhanh** › Định dạng **SQL** › **Thực hiện**.
4. Cách thay thế bằng dòng lệnh trong Terminal của Laragon:

```bash
mysqldump -u root --default-character-set=utf8mb4 websitethoitrang > websitethoitrang.sql
```

File SQL **chỉ** để giảng viên dự phòng khi chấm. Trong nhóm vẫn đồng bộ CSDL bằng `php artisan migrate:fresh --seed`, không gửi file `.sql` qua lại.

## 3. Dàn ý báo cáo Word

Độ dài gợi ý 45 đến 60 trang, trình bày theo mẫu của khoa. Bảng dưới ghi rõ lấy nội dung, hình ở đâu trong dự án để không phải viết lại từ đầu.

Sơ đồ Mermaid trong `docs/` chuyển sang hình bằng cách dán mã vào [mermaid.live](https://mermaid.live), bấm **Actions › PNG** hoặc **SVG**, rồi chèn vào Word.

**Phần mở đầu:** trang bìa · lời cảm ơn · lời cam đoan (nếu học phần yêu cầu khai báo công cụ hỗ trợ đã dùng, ví dụ trợ lý AI, ghi rõ ở đây) · mục lục · danh mục hình, bảng · danh mục từ viết tắt (MVC, ORM, CSRF, XSS, ERD, SKU, COD, CLO...).

### Chương 1. Tổng quan đề tài · 5 đến 6 trang · TV1

| Mục | Nội dung | Lấy từ |
|---|---|---|
| 1.1 Lý do chọn đề tài | Thời trang nữ bán online cạnh tranh bằng trải nghiệm; nhóm muốn kết hợp nghiệp vụ thương mại điện tử với thiết kế giao diện | Mục 2 của đề bài |
| 1.2 Mục tiêu | Gắn với chuẩn đầu ra: CLO1.5 (PHP OOP và MySQL trên Laravel), CLO4 (thiết kế web cho ngành thời trang), CLO3 (làm việc nhóm) | Mục 1 của đề bài |
| 1.3 Phạm vi | Trong phạm vi: website khách và trang quản trị. Ngoài phạm vi: cổng thanh toán tự động, đơn vị vận chuyển, gửi email | `README.md`, mục Tính năng |
| 1.4 Đối tượng sử dụng | Khách nữ 18 đến 30 tuổi, quản trị viên cửa hàng | Mục 2 của đề bài |
| 1.5 Công cụ, môi trường | Laragon, PHP 8.3, Laravel 13, MySQL 8.4, VS Code, Git, Chrome DevTools | `README.md`, mục Công nghệ |
| 1.6 Bố cục báo cáo | Tóm tắt 5 chương | |

### Chương 2. Cơ sở lý thuyết · 10 đến 12 trang · mỗi người viết phần gắn với mảng mình

| Mục | Ý chính, kèm ví dụ trong dự án | Người viết |
|---|---|---|
| 2.1 PHP và lập trình hướng đối tượng | Class, interface, trait, enum của PHP 8.1. Ví dụ: `app/Enums/OrderStatus.php`, trait `HasSlug` | TV1 |
| 2.2 MySQL | Khóa chính, khóa ngoại, index, JOIN, GROUP BY, transaction, khóa dòng `SELECT ... FOR UPDATE` | TV1, TV4 |
| 2.3 Laravel và mô hình MVC | Vòng đời request: Route › Middleware › Controller › Service › Model › View; vì sao thêm tầng Service | TV1 |
| 2.4 Eloquent ORM | Model, quan hệ `hasMany`, `belongsTo`, `belongsToMany`, quan hệ tự tham chiếu; eager loading và lỗi N+1 | TV1 |
| 2.5 Blade | Layout, partial, component (`<x-product-card>`), `@stack`, View Composer | TV2 |
| 2.6 Middleware, Form Request, Policy | Chặn theo vai trò, validate tập trung, quyền trên từng bản ghi | TV1 |
| 2.7 Bảo mật web | CSRF, XSS, SQL injection, mass assignment, session fixation, dò mật khẩu và giới hạn số lần thử | TV1 |
| 2.8 Giao diện, JavaScript | Bootstrap 5, Fetch API, GSAP, View Transitions, `prefers-reduced-motion`, mobile-first | TV2 |
| 2.9 Nghiệp vụ bán hàng trực tuyến | Giỏ hàng, mã giảm giá, VietQR, vòng đời đơn hàng | TV3 |
| 2.10 Thống kê và trực quan dữ liệu | Doanh thu theo thời gian, theo danh mục; Chart.js | TV4 |
| 2.11 Kiểm thử tự động | PHPUnit, Feature test, Unit test, RefreshDatabase, factory | TV1 |

### Chương 3. Phân tích và thiết kế · 12 đến 15 trang

| Mục | Nội dung | Lấy từ |
|---|---|---|
| 3.1 Tác nhân và use case | Khách vãng lai, khách hàng, quản trị viên; sơ đồ use case | `docs/00`, mục 6 |
| 3.2 Đặc tả chức năng | Mỗi người đặc tả 2 use case chính của mảng mình theo bảng mẫu bên dưới | Code và `docs/02` tới `docs/05` |
| 3.3 Sơ đồ ERD | 10 bảng nghiệp vụ và bảng `users` | `docs/00`, mục 5 |
| 3.4 Mô tả bảng | Từ điển dữ liệu từng cột, kiểu, ràng buộc | `docs/01`, mục 7 |
| 3.5 Quy tắc khóa ngoại | Vì sao chọn cascade, restrict hay set null cho từng khóa | `docs/00`, mục "Quy tắc khóa ngoại" |
| 3.6 Sơ đồ luồng | Đăng nhập, lọc sản phẩm bằng AJAX, đặt hàng, trạng thái đơn | `docs/02` mục 2 · `docs/03` mục 2 · `docs/04` mục 2 · `docs/01` mục 2 |
| 3.7 Kiến trúc và tổ chức mã nguồn | Sơ đồ tầng, cây thư mục | `README.md`, mục Cấu trúc thư mục |
| 3.8 Thiết kế giao diện | Design token màu, typography, bố cục trang chủ 10 khối, nguyên tắc chuyển động và khả năng truy cập | Mục 5 của đề bài · `public/css/app.css` mục 01 tới 03 · ảnh 01 tới 06 |
| 3.9 Bảng route | Rút gọn theo nhóm khách, xác thực, API, quản trị | `docs/00`, mục 7 |

Bảng mẫu đặc tả use case, ví dụ use case **Đặt hàng** của TV3:

| Mục | Nội dung |
|---|---|
| Tác nhân | Khách hàng đã đăng nhập |
| Tiền điều kiện | Giỏ hàng có ít nhất 1 sản phẩm còn bán |
| Luồng chính | 1. Mở trang thanh toán, form điền sẵn từ hồ sơ · 2. Chọn COD hoặc chuyển khoản · 3. Bấm Đặt hàng · 4. Hệ thống khóa tồn kho, kiểm tra lại số lượng và mã giảm giá, tạo đơn, trừ kho, xóa giỏ · 5. Hiện trang thành công, có VietQR nếu chuyển khoản |
| Luồng phụ | 4a. Có món vừa hết hàng: không tạo đơn, báo tên món · 4b. Mã giảm giá vừa hết lượt: không tạo đơn, báo lý do · 1a. Chưa đăng nhập: chuyển tới đăng nhập, xong quay lại thanh toán |
| Hậu điều kiện | Đơn ở trạng thái "Chờ xác nhận", tồn kho đã trừ, lượt dùng mã tăng 1 |

Gợi ý use case để đặc tả: TV1 đăng ký, đăng nhập · TV2 lọc sản phẩm, tìm kiếm · TV3 đặt hàng, hủy đơn · TV4 thêm sản phẩm, đổi trạng thái đơn.

### Chương 4. Cài đặt và kết quả · 12 đến 15 trang

| Mục | Nội dung | Lấy từ |
|---|---|---|
| 4.1 Cài đặt | Các bước trên Laragon, tài khoản demo | `README.md` |
| 4.2 Giao diện khách hàng | Hình 4.1 trở đi, mỗi hình một câu chú thích chức năng | Ảnh 01 tới 17, ảnh 23 |
| 4.3 Giao diện quản trị | Tổng quan, sản phẩm, đơn hàng, hóa đơn | Ảnh 18 tới 22 |
| 4.4 Đoạn code tiêu biểu | Mỗi người chọn 2 đoạn ở bảng dưới, chụp code kèm giải thích ngắn | Code |
| 4.5 Kiểm thử | Bảng 7 test đề bài; số liệu 242 test; test chống N+1; phép thử khóa tồn kho trên MySQL | `docs/06` mục 2 · `docs/04` mục 8 |
| 4.6 Hiệu năng và giao diện điện thoại | Số câu SQL mỗi trang; thời gian trước và sau cache; rà soát 34 trang ở khổ 375px | `docs/04` mục 8 · `docs/05` mục 7 · `docs/06` mục 3, 4 |

Đoạn code tiêu biểu nên đưa vào báo cáo:

| Người | Đoạn code | Vị trí |
|---|---|---|
| TV1 | Đăng nhập: giới hạn 5 lần sai, khóa theo email và IP | `app/Http/Requests/Auth/LoginRequest.php`, hàm `authenticate()` (dòng 47) |
| TV1 | Luồng trạng thái đơn bằng enum | `app/Enums/OrderStatus.php`, `nextStatuses()`, `canTransitionTo()` (dòng 72 tới 90) |
| TV2 | Tìm kiếm gõ không dấu "dam" ra "Đầm" | `app/Services/ProductCatalogService.php`, `keywordVariants()` (dòng 415) |
| TV2 | Ẩn hiệu ứng bằng class `js-motion`, an toàn khi CDN lỗi | `resources/views/partials/motion-boot.blade.php` |
| TV3 | Đặt hàng trong transaction, khóa tồn kho | `app/Services/OrderService.php`, `place()` (dòng 35 tới 95) |
| TV3 | 6 bước kiểm tra mã giảm giá | `app/Services/CouponService.php`, `problemWith()` |
| TV4 | Doanh thu theo danh mục gốc, SQL JOIN và GROUP BY | `app/Services/DashboardService.php`, `revenueByCategory()` (dòng 112) |
| TV4 | Lưu ảnh tải lên an toàn, dọn file khi lỗi | `app/Services/ProductAdminService.php` (dòng 28 tới 45) · `app/Services/ImageUploadService.php` |

### Chương 5. Kết luận · 3 đến 4 trang · TV1 tổng hợp

| Mục | Ý chính |
|---|---|
| 5.1 Kết quả đạt được | Đối chiếu từng mục tiêu ở 1.2 và từng mục "Định nghĩa hoàn thành" của đề bài: chạy sau `migrate:fresh --seed`, validation tiếng Việt, phân quyền, hiển thị đúng ở 375px và 1440px, không lỗi console, không N+1, có thông báo phản hồi |
| 5.2 Hạn chế | Chuyển khoản do quản trị xác nhận thủ công; chưa gửi email; chưa có chức năng quên mật khẩu; timeline đơn chỉ lưu thời điểm đặt và lần cập nhật gần nhất vì chưa có bảng lịch sử trạng thái; tìm kiếm dùng LIKE, chưa phải tìm kiếm toàn văn; ảnh sản phẩm là ảnh minh họa |
| 5.3 Hướng phát triển | Cổng thanh toán (VNPay, MoMo) tự xác nhận qua webhook; email xác nhận đơn chạy qua hàng đợi; bảng lịch sử trạng thái đơn; tìm kiếm toàn văn; gợi ý sản phẩm theo lịch sử xem; chạy test tự động trên GitHub Actions; triển khai lên hosting thật |

**Tài liệu tham khảo:** tài liệu Laravel 13.x (laravel.com/docs) · PHP Manual · MySQL 8.4 Reference Manual, mục InnoDB Locking · MDN Web Docs (Fetch API, View Transitions, `prefers-reduced-motion`) · WCAG 2.2, tiêu chí 2.5.5 Target Size · tài liệu GSAP, Swiper, Chart.js · tài liệu VietQR.

**Phụ lục:** A. Bảng phân công chi tiết theo file (lấy mục 1 của từng file `docs/0x`) · B. Bảng tự đánh giá đóng góp (mục 6 bên dưới) · C. Hướng dẫn cài đặt (README) · D. Kết quả chạy `php artisan test`.

## 4. Dàn ý slide

14 slide, khoảng 13 phút. Mỗi slide tối đa 5 dòng chữ, ưu tiên ảnh thật trong `docs/screenshots`. Dùng màu và phông của dự án: nền `#FFF8FA`, chữ `#2B1E24`, nhấn `#B85C80`, tiêu đề Playfair Display, nội dung Be Vietnam Pro. Xuất thêm bản PDF phòng máy chiếu thiếu phông.

| # | Tiêu đề | Nội dung chính | Hình | Trình bày | Thời gian |
|---|---|---|---|---|---|
| 1 | Bloomie: Dịu dàng là một kiểu cá tính | Tên đề tài, học phần, nhóm, giảng viên hướng dẫn | Ảnh 01 | TV1 | 0:30 |
| 2 | Bài toán và mục tiêu | Cửa hàng thời trang nữ trực tuyến; 3 chuẩn đầu ra CLO1.5, CLO4, CLO3; phạm vi | | TV1 | 0:45 |
| 3 | Công nghệ và kiến trúc | Laravel MVC thêm tầng Service; Blade, Bootstrap, JS thuần; không npm, Vite | Sơ đồ tầng | TV1 | 1:00 |
| 4 | Cơ sở dữ liệu | ERD 11 bảng; quy tắc khóa ngoại; seed cố định, 40 sản phẩm, 49 đơn | ERD | TV1 | 1:00 |
| 5 | Bảo mật | CSRF, XSS, mass assignment, giới hạn đăng nhập sai, đổi session ID, middleware, policy | | TV1 | 1:00 |
| 6 | Thiết kế "Soft Editorial" | Design token, typography, chuyển động chỉ dùng transform và opacity, chế độ giảm chuyển động | Ảnh 01, 02, 04 | TV2 | 1:00 |
| 7 | Trải nghiệm mua sắm | Lọc AJAX giữ URL, tìm kiếm không dấu, chi tiết sản phẩm, xem nhanh | Ảnh 06, 07, 09 | TV2 | 1:00 |
| 8 | Giỏ hàng và mã giảm giá | Session chỉ lưu id và số lượng, giá luôn đọc lại từ CSDL; 6 bước kiểm tra mã | Ảnh 10, 11 | TV3 | 1:00 |
| 9 | Đặt hàng an toàn | Transaction và `lockForUpdate`; thử 2 người mua món cuối: người sau chờ 3,9 giây rồi bị từ chối, tồn kho không âm | Sơ đồ luồng đặt hàng `docs/04` | TV3 | 1:15 |
| 10 | VietQR và đơn hàng của khách | QR điền sẵn số tiền và mã đơn; timeline; tự hủy đơn và hoàn kho | Ảnh 13, 15 | TV3 | 0:45 |
| 11 | Trang quản trị và thống kê | Doanh thu cùng kỳ; SQL JOIN, GROUP BY, COALESCE; biểu đồ Chart.js | Ảnh 18 | TV4 | 1:00 |
| 12 | Quản lý sản phẩm và đơn | Biến thể, ảnh, SKU tự sinh; luồng trạng thái kiểm tra ở server; in hóa đơn | Ảnh 20, 21, 22 | TV4 | 1:00 |
| 13 | Kiểm thử và chất lượng | 242 test, 7 yêu cầu đề bài; chặn N+1; rà 34 trang ở 375px; vùng bấm 44px | Ảnh 23 | TV1 | 1:00 |
| 14 | Kết luận và hướng phát triển | Đạt được, hạn chế, hướng phát triển; mời xem demo và đặt câu hỏi | | TV1 | 0:45 |

## 5. Kịch bản video demo

Khoảng 4 phút 30 giây, quay màn hình 1920 x 1080 bằng OBS Studio, 30 khung hình mỗi giây.

**Chuẩn bị trước khi quay:**

1. `php artisan migrate:fresh --seed` để dữ liệu sạch, rồi `php artisan optimize`.
2. Bật OPcache theo mục 3.3 của `docs/06` để trang mở nhanh.
3. Chrome: thu phóng 100%, ẩn thanh dấu trang, tắt thông báo của Windows, mở sẵn 2 cửa sổ: một cửa sổ khách, một cửa sổ ẩn danh cho quản trị.
4. Windows bật "Hiệu ứng hoạt ảnh" để hiệu ứng chạy đầy đủ.
5. Quay thử một lần, bấm giờ từng cảnh.

| Thời gian | Cảnh | Thao tác | Lời thoại gợi ý | Người |
|---|---|---|---|---|
| 0:00 – 0:20 | Mở đầu | Mở trang chủ lần đầu: preloader, hero | "Xin chào, nhóm [TÊN NHÓM] giới thiệu Bloomie, website thời trang nữ viết bằng Laravel." | TV1 |
| 0:20 – 0:50 | Trang chủ | Cuộn qua danh mục nổi bật, lookbook ghim khi cuộn, bấm một chấm hotspot, Flash sale đếm ngược | "Trang chủ theo phong cách tạp chí, hiệu ứng chỉ dùng transform và opacity nên vẫn mượt." | TV2 |
| 0:50 – 1:20 | Danh sách, tìm kiếm | Lọc size M và khoảng giá, URL đổi theo, bấm F5 vẫn giữ bộ lọc; mở tìm kiếm gõ "dam" | "Bộ lọc chạy bằng AJAX, gõ không dấu vẫn tìm ra đầm." | TV2 |
| 1:20 – 1:45 | Chi tiết, thêm vào giỏ | Đổi màu, size thấy tồn kho đổi; bấm Thêm vào giỏ: ảnh bay vào giỏ, drawer mở | "Mỗi biến thể có tồn kho riêng, size hết hàng bị khóa." | TV3 |
| 1:45 – 2:25 | Giỏ hàng, thanh toán | Nhập BLOOMIE10; bấm Thanh toán khi chưa đăng nhập, đăng nhập `khach@bloomie.test`, quay lại đúng trang; chọn chuyển khoản, đặt hàng | "Giá luôn đọc lại từ CSDL. Đặt hàng chạy trong transaction có khóa tồn kho." | TV3 |
| 2:25 – 2:45 | VietQR, đơn của tôi | Trang thành công có QR; mở Đơn hàng của tôi, xem timeline | "Mã QR điền sẵn số tiền, nội dung chuyển khoản là mã đơn." | TV3 |
| 2:45 – 3:35 | Quản trị | Đăng nhập `admin@bloomie.test`: biểu đồ doanh thu; mở đơn vừa đặt, chuyển sang Đã xác nhận, đánh dấu đã thanh toán, in hóa đơn; thêm nhanh một sản phẩm có ảnh và biến thể | "Luồng trạng thái được kiểm tra ở server, không chỉ ẩn nút." | TV4 |
| 3:35 – 4:00 | Bảo mật | Dùng tài khoản khách mở `/admin` ra trang 403; quản trị khóa tài khoản khách, khách bấm tiếp thì bị đăng xuất | "Middleware chặn theo vai trò, tài khoản bị khóa bị đăng xuất ngay." | TV1 |
| 4:00 – 4:20 | Điện thoại | DevTools chọn iPhone: trang chủ, chi tiết, drawer giỏ hàng | "Giao diện mobile-first, vùng bấm tối thiểu 44px." | TV2 |
| 4:20 – 4:30 | Kết thúc | Terminal chạy `php artisan test`: 242 test đạt | "Cảm ơn thầy cô và các bạn đã theo dõi." | TV1 |

## 6. Mẫu bảng tự đánh giá đóng góp (Phụ lục B của báo cáo)

Số commit lấy bằng lệnh `git shortlog -sn --all`. Cột phần trăm của cả nhóm cộng lại bằng 100%.

| Thành viên | MSSV | Phần việc chính | Số commit | Tự đánh giá | Nhóm đánh giá | Ghi chú |
|---|---|---|---|---|---|---|
| [TV1] | | Nền tảng, bảo mật, CSDL, kiểm thử, tích hợp | | % | % | |
| [TV2] | | Giao diện, chuyển động, trang khách, SEO | | % | % | |
| [TV3] | | Giỏ hàng, mã giảm giá, đặt hàng, VietQR, đánh giá | | % | % | |
| [TV4] | | Quản trị, thống kê, biểu đồ, in hóa đơn | | % | % | |

## 7. Đã kiểm tra

| Hạng mục | Kết quả |
|---|---|
| Ảnh và link trong README, tài liệu giai đoạn 7 | Mọi đường dẫn trỏ tới file có thật |
| Số liệu trong README, dàn ý | Lấy từ CSDL sau khi seed (11 người dùng, 31 danh mục, 40 sản phẩm, 286 biến thể, 128 ảnh, 49 đơn, 30 đánh giá, 6 liên hệ) và từ lệnh đếm file, đếm test |
| Vị trí dòng code trong dàn ý và câu hỏi vấn đáp | Đối chiếu bằng `grep -n` trên mã nguồn hiện tại |
| PHPUnit | 242/242 đạt |
