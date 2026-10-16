# Bloomie · Website thời trang nữ

> **Dịu dàng là một kiểu cá tính.**
> Đồ án học phần **Lập trình mã nguồn mở**, Khoa Công nghệ thông tin, Trường Đại học Công Thương TP.HCM (HUIT).
> Nhóm **[TÊN NHÓM]**: [TV1] · [TV2] · [TV3] · [TV4].

Bloomie là cửa hàng thời trang nữ bán trực tuyến cho khách 18 đến 30 tuổi, gồm **website khách hàng** theo phong cách tạp chí thời trang "Soft Editorial" tông hồng pastel, và **trang quản trị** có thống kê doanh thu. Dự án viết bằng Laravel theo mô hình MVC kèm tầng Service, không dùng npm, Vite hay bộ khởi tạo đăng nhập có sẵn, nên mọi máy cài Laragon đều chạy được ngay.

![Trang chủ Bloomie](docs/screenshots/01-trang-chu.jpg)

| Danh sách sản phẩm, lọc bằng AJAX | Chi tiết sản phẩm |
|---|---|
| ![Danh sách sản phẩm có bộ lọc](docs/screenshots/07-danh-sach-loc.jpg) | ![Chi tiết sản phẩm](docs/screenshots/09-chi-tiet-san-pham.jpg) |
| **Giỏ hàng dạng drawer** | **Đặt hàng thành công, mã VietQR** |
| ![Giỏ hàng dạng drawer](docs/screenshots/10-gio-hang-drawer.jpg) | ![Trang đặt hàng thành công có VietQR](docs/screenshots/13-dat-hang-vietqr.jpg) |
| **Quản trị: Tổng quan và biểu đồ** | **Quản trị: chi tiết đơn, đổi trạng thái** |
| ![Trang tổng quan quản trị](docs/screenshots/18-admin-tong-quan.jpg) | ![Chi tiết đơn trong trang quản trị](docs/screenshots/21-admin-chi-tiet-don.jpg) |

![Giao diện điện thoại: trang chủ, chi tiết sản phẩm, giỏ hàng](docs/screenshots/23-dien-thoai.jpg)

Toàn bộ 23 ảnh chụp nằm trong [`docs/screenshots`](docs/screenshots).

## Mục lục

1. [Tính năng](#tính-năng)
2. [Công nghệ](#công-nghệ)
3. [Cài đặt trên Laragon](#cài-đặt-trên-laragon)
4. [Tài khoản và dữ liệu mẫu](#tài-khoản-và-dữ-liệu-mẫu)
5. [Kiểm thử](#kiểm-thử)
6. [Lệnh thường dùng](#lệnh-thường-dùng)
7. [Cấu trúc thư mục](#cấu-trúc-thư-mục)
8. [Phân công và quy trình Git](#phân-công-và-quy-trình-git)
9. [Tài liệu theo giai đoạn](#tài-liệu-theo-giai-đoạn)
10. [Lỗi thường gặp](#lỗi-thường-gặp)

## Tính năng

**Khách hàng**

- Trang chủ nhiều hiệu ứng: hero trình chiếu, danh mục nổi bật, "Shop the look" ghim khi cuộn có chấm hotspot, Flash sale đếm ngược, sản phẩm bán chạy tính từ đơn thật.
- Danh sách sản phẩm lọc bằng AJAX theo danh mục (gồm cả danh mục con), khoảng giá, size, màu, đang giảm giá; sắp xếp; 12 sản phẩm mỗi trang; URL giữ bộ lọc khi F5 hoặc gửi link.
- Tìm kiếm toàn màn hình có gợi ý tức thì, gõ không dấu "dam" vẫn ra "Đầm".
- Chi tiết sản phẩm: chọn màu và size theo tồn kho từng biến thể, phóng to ảnh, bảng size, đánh giá, sản phẩm đã xem gần đây; xem nhanh trong popup.
- Giỏ hàng lưu trong session, ảnh "bay" vào giỏ, drawer trượt; mã giảm giá; miễn phí giao hàng từ 499.000₫.
- Thanh toán COD hoặc chuyển khoản có **mã VietQR** điền sẵn số tiền và nội dung.
- Đặt hàng trong transaction có **khóa tồn kho** `lockForUpdate()`, hai người không thể cùng mua món cuối cùng.
- Tài khoản: đăng ký, đăng nhập có giới hạn 5 lần sai mỗi phút, ghi nhớ đăng nhập, hồ sơ, đổi mật khẩu, lịch sử đơn có timeline, tự hủy đơn và hoàn kho, sản phẩm yêu thích, đánh giá sau khi nhận hàng.

**Quản trị** (`/admin`)

- Tổng quan: doanh thu tháng so cùng kỳ, biểu đồ doanh thu 6 tháng và theo danh mục (Chart.js), top sản phẩm, top khách hàng.
- CRUD danh mục 2 cấp, sản phẩm có nhiều ảnh và biến thể size, màu, tồn kho; SKU tự sinh.
- Đơn hàng: lọc, đổi trạng thái đúng luồng (kiểm tra ở server), hủy và hoàn kho, xác nhận thanh toán, in hóa đơn A4.
- Khách hàng (khóa tài khoản là bị đăng xuất ngay), mã giảm giá, ẩn hiện đánh giá, hộp thư liên hệ.

**Chất lượng**

- Giao diện mobile-first, vùng bấm tối thiểu 44px trên màn hình cảm ứng, tôn trọng chế độ "Giảm chuyển động" của hệ điều hành.
- 242 test PHPUnit, có test riêng chặn lỗi N+1 query.

## Công nghệ

| Thành phần | Phiên bản |
|---|---|
| PHP | 8.3 |
| Laravel | 13 (đề bài ghi Laravel 12; cấu trúc từ bản 11 trở đi giống nhau) |
| CSDL | MySQL 8.4 của Laragon (dùng được MariaDB), quản lý bằng Migration và Seeder |
| Giao diện | Blade (layout, partial, component) + Bootstrap 5.3.8 + CSS tự viết theo design token |
| JavaScript | JS thuần ES6, `fetch` có header `X-CSRF-TOKEN` |
| Thư viện qua CDN, ghim phiên bản, có mã SRI | Bootstrap Icons 1.13.1, GSAP 3.13.0 (ScrollTrigger, SplitText), Swiper 11.2.10, Lenis 1.3.26, Chart.js 4.5.1 (chỉ trang quản trị) |
| Phông chữ | Playfair Display, Be Vietnam Pro (Google Fonts) |
| Kiểm thử | PHPUnit 12, Laravel Pint |

Không dùng npm, Vite, Tailwind, Breeze, Jetstream, Livewire, jQuery.

## Cài đặt trên Laragon

**Yêu cầu:** Laragon bản Full (Apache, PHP 8.3 trở lên, MySQL), Composer 2, Git. PHP cần các extension `pdo_mysql`, `mbstring`, `openssl`, `fileinfo` (Laragon bật sẵn). Máy cần có mạng để tải thư viện CDN và ảnh mẫu.

```bash
# 1. Lấy mã nguồn vào thư mục www của Laragon (tên thư mục quyết định tên miền)
cd C:\laragon\www
git clone <đường-dẫn-repo> WebsiteThoiTrang
cd WebsiteThoiTrang

# 2. Cài thư viện PHP
composer install

# 3. Tạo file cấu hình và khóa ứng dụng
copy .env.example .env
php artisan key:generate

# 4. Tạo CSDL utf8mb4 (hoặc tạo bằng HeidiSQL qua nút Database của Laragon)
mysql -u root -e "CREATE DATABASE websitethoitrang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

# 5. Tạo bảng và dữ liệu mẫu, nối thư mục ảnh tải lên
php artisan migrate:fresh --seed
php artisan storage:link
```

6. Mở `.env` kiểm tra lại: `APP_URL`, các dòng `DB_*`, và thông tin ngân hàng `SHOP_BANK_ID`, `SHOP_BANK_ACCOUNT`, `SHOP_BANK_NAME` dùng để sinh mã VietQR.
7. Laragon › **Reload** để Apache nhận tên miền mới, rồi mở **http://websitethoitrang.test:8080**.
   Apache của Laragon chạy cổng 80 thì bỏ `:8080` ở địa chỉ và trong `APP_URL`.

Cách nhanh: sau bước 1 và bước 4, lệnh `composer setup` tự chạy các bước 2, 3, 5.

## Tài khoản và dữ liệu mẫu

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị | `admin@bloomie.test` | `12345678` |
| Khách hàng demo | `khach@bloomie.test` | `12345678` |

9 khách hàng còn lại cũng dùng mật khẩu `12345678`, email xem ở `/admin/users`.

| Mã giảm giá | Ưu đãi |
|---|---|
| `BLOOMIE10` | Giảm 10%, tối đa 100.000₫, đơn từ 300.000₫ |
| `FREESHIP` | Giảm 30.000₫ (bằng phí giao hàng), đơn từ 199.000₫ |
| `SUMMER50K` | Giảm 50.000₫, đơn từ 599.000₫ |

Seeder sinh dữ liệu tiếng Việt cố định (cùng một kết quả trên mọi máy): 8 danh mục gốc và 23 danh mục con, 40 sản phẩm, 286 biến thể, 128 ảnh, 49 đơn hàng trải đều 6 tháng (32 hoàn thành, 7 đã hủy, 10 đang xử lý), 30 đánh giá, 6 tin liên hệ. Ảnh sản phẩm lấy từ picsum.photos; đặt ảnh thật vào `public/images/seed` thì seeder tự dùng ảnh thật.

## Kiểm thử

```bash
php artisan test                  # toàn bộ 242 test
php artisan test --group=de-bai   # 8 test đúng yêu cầu của đề bài
php vendor/bin/pint               # định dạng code theo chuẩn PSR-12 của Laravel
```

Test chạy trên SQLite trong bộ nhớ nên không đụng tới dữ liệu MySQL. File `phpunit.xml` cố ý chặn test đọc cấu hình đã cache, xem mục 3.2 của [`docs/06-giai-doan-6-hoan-thien.md`](docs/06-giai-doan-6-hoan-thien.md).

## Lệnh thường dùng

| Việc cần làm | Lệnh |
|---|---|
| Đồng bộ CSDL với cả nhóm sau khi kéo code mới | `php artisan migrate:fresh --seed` |
| Tăng tốc trước buổi demo, vấn đáp | `php artisan optimize` |
| Đang sửa code, sửa `.env` hoặc route | `php artisan optimize:clear` |
| Xem toàn bộ route | `php artisan route:list --except-vendor` |

Cả nhóm đồng bộ CSDL bằng Migration và Seeder, **không** gửi file `.sql` qua lại: schema là code nên mọi máy luôn có cùng cấu trúc.

## Cấu trúc thư mục

```text
app/
├── Enums/                    OrderStatus (luồng trạng thái), PaymentMethod, CouponType, UserRole
├── Http/Controllers/Client/  Trang khách: sản phẩm, giỏ hàng, thanh toán, đơn hàng, yêu thích, đánh giá...
├── Http/Controllers/Admin/   Trang quản trị: tổng quan, danh mục, sản phẩm, đơn, khách, mã giảm giá...
├── Http/Controllers/Auth/    Đăng nhập, đăng ký (tự viết, không dùng Breeze)
├── Http/Requests/            Form Request cho mọi form, thông báo lỗi tiếng Việt
├── Http/Middleware/          EnsureUserIsAdmin, EnsureUserIsActive
├── Policies/                 OrderPolicy, ReviewPolicy
├── Services/                 CartService, CouponService, OrderService, VietQrService, ProductCatalogService,
│                             DashboardService, ProductAdminService, ImageUploadService
└── helpers.php               format_vnd() → 350.000₫ và các hàm dùng chung
database/                     migrations, factories, seeders
resources/views/              layouts, partials, components, client, admin, errors
public/css/                   app.css (design system trang khách), admin.css
public/js/                    app.js, motion.js, home.js, filters.js, product.js, search.js, cart.js, wishlist.js, admin.js
lang/vi/                      Thông báo validation và đăng nhập tiếng Việt
tests/                        Feature và Unit test (PHPUnit)
docs/                         Tài liệu từng giai đoạn, bộ đọc hiểu mã nguồn, ảnh chụp màn hình
```

## Phân công và quy trình Git

| Thành viên | Phụ trách |
|---|---|
| **[TV1]** trưởng nhóm | Nền tảng và bảo mật: migration, model, seeder, đăng nhập, đăng ký, hồ sơ, middleware, policy, enum trạng thái đơn, layout gốc, trang lỗi, kiểm thử, tích hợp nhánh, README |
| **[TV2]** | Giao diện và trải nghiệm khách: design system, chuyển động, thẻ sản phẩm, trang chủ, danh sách và lọc AJAX, chi tiết, xem nhanh, tìm kiếm, trang tĩnh, SEO |
| **[TV3]** | Nghiệp vụ mua hàng: giỏ hàng, yêu thích, mã giảm giá, thanh toán, OrderService khóa tồn kho, VietQR, đơn hàng phía khách, hủy đơn, đánh giá |
| **[TV4]** | Quản trị và thống kê: layout quản trị, CRUD danh mục, sản phẩm, biến thể, ảnh, quản lý đơn và in hóa đơn, khách hàng, mã giảm giá, đánh giá, liên hệ, tổng quan và biểu đồ |

- Nhánh: `main` (bản nộp, luôn chạy được) ← `dev` (tích hợp) ← `feature/<tên>-<chức-năng>`.
- Xong chức năng thì tạo Pull Request vào `dev`, TV1 review rồi merge; không push thẳng `main`.
- Commit message: `feat: ...`, `fix: ...`, `style: ...`, `docs: ...`, `test: ...`.
- Lịch sử commit của từng người là bằng chứng đóng góp khi chấm điểm thành viên.

## Tài liệu theo giai đoạn

| Giai đoạn | Tài liệu |
|---|---|
| 0. Khởi động | [ERD, sơ đồ use case, bảng toàn bộ route](docs/00-giai-doan-0-khoi-dong.md) |
| 1. Cơ sở dữ liệu | [Migration, model, seeder, từ điển dữ liệu](docs/01-giai-doan-1-csdl.md) |
| 2. Nền tảng | [Đăng nhập, middleware, layout, design system](docs/02-giai-doan-2-nen-tang.md) |
| 3. Trang khách | [Trang chủ, lọc AJAX, chi tiết, tìm kiếm](docs/03-giai-doan-3-trang-khach.md) |
| 4. Mua hàng | [Giỏ hàng, mã giảm giá, đặt hàng, VietQR](docs/04-giai-doan-4-mua-hang.md) |
| 5. Quản trị | [Tổng quan, CRUD, quản lý đơn](docs/05-giai-doan-5-quan-tri.md) |
| 6. Hoàn thiện | [Kiểm thử, tối ưu, rà soát điện thoại, checklist chạy thử](docs/06-giai-doan-6-hoan-thien.md) |
| 7. Bàn giao | [Dàn ý báo cáo, slide, kịch bản video](docs/07-giai-doan-7-ban-giao.md) · [20 câu hỏi vấn đáp](docs/07-cau-hoi-van-dap.md) |
| Đọc hiểu 1. Tổng quan | [Kiến trúc, vòng đời một yêu cầu, bản đồ thư mục, chỉ mục theo thành viên](docs/08-doc-hieu-tong-quan.md) |
| Đọc hiểu 2. Luồng hoạt động | [21 luồng chức năng: chạy qua file nào, hàm nào, theo thứ tự nào](docs/09-doc-hieu-luong-hoat-dong.md) |
| Đọc hiểu 3. File phía server | [Từng file trong route, app, config, database, lang, tests](docs/10-doc-hieu-file-backend.md) |
| Đọc hiểu 4. File giao diện | [Từng file Blade, CSS, JavaScript và thư mục public](docs/11-doc-hieu-file-giao-dien.md) |

## Lỗi thường gặp

| Hiện tượng | Cách sửa |
|---|---|
| Mở tên miền ra trang trắng hoặc trang của Laragon | Laragon › Reload để Apache nạp tên miền mới |
| `SQLSTATE[HY000] [1049] Unknown database` | Chưa tạo CSDL, làm lại bước 4 |
| `No application encryption key has been specified` | Chạy `php artisan key:generate` |
| Ảnh sản phẩm vừa tải lên báo 404 | Chạy `php artisan storage:link` |
| Sửa `.env` không có tác dụng, route mới báo 404 | Cache đang bật: `php artisan optimize:clear` |
| Trang chậm khoảng 0,7 giây mỗi lần mở | OPcache đang tắt: Laragon › PHP › php.ini, bỏ dấu `;` ở `zend_extension=opcache` và `opcache.enable=1`, rồi Reload. Chi tiết ở mục 3.3 của `docs/06` |
| Không thấy ảnh, biểu đồ, hiệu ứng | Máy không có mạng nên không tải được CDN và ảnh picsum |
| Đăng nhập sai nhiều lần bị chặn | Đúng thiết kế: sai 5 lần trong 1 phút thì chờ 60 giây |

---

Đồ án học tập, phục vụ học phần Lập trình mã nguồn mở tại HUIT. Ảnh minh họa lấy từ [picsum.photos](https://picsum.photos), mã VietQR sinh qua dịch vụ [img.vietqr.io](https://www.vietqr.io).
