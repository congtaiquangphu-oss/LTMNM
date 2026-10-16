# Giai đoạn 1 – Cơ sở dữ liệu

> Migration · Model · Enum · Factory · Seeder. Người phụ trách: **[TV1] – Trưởng nhóm**.
> Đồng bộ CSDL trên mọi máy bằng một lệnh: `php artisan migrate:fresh --seed` (khoảng 15 giây).

## 1. Danh sách file

| File | Nội dung | TV |
|---|---|---|
| `database/migrations/0001_01_01_000000_create_users_table.php` | Sửa bảng users mặc định: thêm phone, address, role, is_active; bỏ email_verified_at | TV1 |
| `database/migrations/2026_10_14_000001` … `000010` | 10 bảng nghiệp vụ, đánh số theo thứ tự khóa ngoại | TV1 |
| `app/Models/User, Category, Product, ProductImage, ProductVariant, Coupon, Order, OrderItem, Review, Contact` | Quan hệ, `$fillable`, `casts()`, scope, accessor | TV1 (TV3, TV4 bổ sung method nghiệp vụ ở giai đoạn 4, 5) |
| `app/Models/Concerns/HasSlug.php` | Trait tự sinh slug duy nhất từ tên | TV1 |
| `app/Enums/OrderStatus, PaymentMethod, CouponType, UserRole` + `Concerns/HasOptions.php` | Enum có nhãn tiếng Việt, luồng chuyển trạng thái | TV1 |
| `database/factories/*Factory.php` (10 file) | Dữ liệu giả cho test và seeder, có các state như `admin()`, `onSale()`, `completed()` | TV1 |
| `database/seeders/*Seeder.php` (9 file) + `Support/SeedImage.php` | Dữ liệu mẫu tiếng Việt, chọn ảnh thật hoặc picsum | TV1 |
| `app/Providers/AppServiceProvider.php` | Bật cảnh báo N+1 và cảnh báo quên `$fillable` khi phát triển | TV1 |
| `app/helpers.php` (thêm `image_url()`), `public/images/placeholder.svg` | Đổi đường dẫn ảnh trong CSDL thành URL; ảnh thay thế khi thiếu | TV1 |

Migration được đổi tên thành số thứ tự `000001` … `000010` vì Laravel chạy migration theo thứ tự tên file: bảng được tham chiếu (categories, products, users) phải tạo trước bảng chứa khóa ngoại (products, order_items…).

## 2. Luồng trạng thái đơn hàng

```mermaid
stateDiagram-v2
    [*] --> pending: Khách đặt hàng
    pending --> confirmed: Admin xác nhận
    pending --> cancelled: Khách hoặc admin hủy, hoàn kho
    confirmed --> shipping: Bàn giao vận chuyển
    confirmed --> cancelled: Admin hủy, hoàn kho
    shipping --> completed: Giao thành công
    completed --> [*]
    cancelled --> [*]
```

Luồng này nằm trong `OrderStatus::nextStatuses()` và được kiểm tra ở server bằng `canTransitionTo()`. Khách chỉ tự hủy được khi đơn còn `pending` (`isCancellableByCustomer()`).

## 3. Quan hệ Eloquent

| Model | Phương thức | Loại quan hệ | Ý nghĩa |
|---|---|---|---|
| User | `orders()`, `reviews()` | hasMany | Đơn hàng, đánh giá của khách |
| User | `wishlistProducts()` | belongsToMany qua bảng `wishlists` | Sản phẩm yêu thích |
| Category | `parent()` / `children()` | belongsTo / hasMany **tự tham chiếu** | Áo > Áo sơ mi |
| Category | `products()` | hasMany | Sản phẩm trực tiếp của danh mục |
| Product | `category()` | belongsTo | Danh mục con chứa sản phẩm |
| Product | `images()`, `variants()`, `reviews()`, `visibleReviews()` | hasMany | Ảnh (đã sắp xếp), biến thể, đánh giá |
| Product | `wishlistedBy()` | belongsToMany | Những khách đã thả tim |
| Product | `orderItems()` | **hasManyThrough** qua product_variants | Dòng đơn của sản phẩm, để tính bán chạy |
| ProductImage, ProductVariant | `product()` | belongsTo | |
| ProductVariant | `orderItems()` | hasMany | |
| Coupon | `orders()` | hasMany | Đơn đã dùng mã |
| Order | `user()`, `coupon()` / `items()` | belongsTo / hasMany | |
| OrderItem | `order()`, `variant()` | belongsTo | `variant` có thể null khi biến thể đã bị xóa |
| Review | `user()`, `product()` | belongsTo | |

**Scope** (điều kiện truy vấn dùng lại): `Product::active()`, `featured()`, `onSale()`, `inCategory($category)` (gồm cả danh mục con); `Category::roots()`, `ordered()`; `ProductVariant::inStock()`, `lowStock()`, `orderBySize()`; `Order::completed()`; `User::customers()`; `Review::visible()`; `Contact::unread()`.

**Accessor** (thuộc tính tính toán): `$product->final_price`, `is_on_sale`, `discount_percent`, `is_new`, `thumbnail_url`; `$category->image_url`; `$image->url`; `$variant->label` ("M / Hồng phấn"); `$item->line_total`, `thumbnail_url`.

## 4. Quyết định thiết kế (chuẩn bị vấn đáp)

1. **Tiền lưu `DECIMAL(12,0)`, model ép kiểu `integer`.** DECIMAL lưu chính xác tuyệt đối, FLOAT lưu xấp xỉ nên cộng tiền có thể lệch. Tiền Việt không có phần lẻ nên PHP làm việc với số nguyên.
2. **Tồn kho theo biến thể** (size + màu) chứ không theo sản phẩm, vì mỗi tổ hợp hết hàng độc lập. Cột `stock` là UNSIGNED nên CSDL từ chối số âm, là lớp bảo vệ cuối nếu code trừ kho sai.
3. **`order_items` lưu snapshot** tên, size, màu, ảnh, giá. Sản phẩm đổi giá hay bị xóa thì hóa đơn cũ vẫn đúng như lúc mua.
4. **Chọn onDelete theo ý nghĩa nghiệp vụ.** `restrict` cho danh mục (còn con, còn sản phẩm) và users có đơn; `cascade` cho ảnh, biến thể, wishlist, đánh giá; `set null` cho coupon của đơn và biến thể của dòng đơn. Tên ràng buộc thật trong CSDL xem ở mục 7.
5. **Ràng buộc unique kép**: `product_variants(product_id, size, color)`, `reviews(user_id, product_id)`, khóa chính kép `wishlists(user_id, product_id)`. CSDL tự chặn dữ liệu trùng kể cả khi code quên kiểm tra.
6. **Index theo truy vấn thật**: `products(is_active, created_at)` cho trang danh sách "mới nhất"; `orders(status, created_at)` cho dashboard doanh thu; `reviews(product_id, is_visible)` cho trang chi tiết. Không thêm index đơn lẻ trùng với cột đầu của index ghép.
7. **Cột trạng thái không nằm trong `$fillable`**: `users.role`, `users.is_active`, `orders.status`, `orders.is_paid`, `coupons.used_count`, `reviews.is_visible`, `contacts.is_read`. Kẻ xấu thêm `<input name="role" value="admin">` vào form đăng ký cũng không thành admin được. Code nghiệp vụ đổi các cột này bằng cách gán trực tiếp, VD `$order->status = OrderStatus::Confirmed`.
8. **Enum PHP 8.1** cho trạng thái, vai trò, phương thức thanh toán, loại mã. Gõ sai tên thì PHP báo lỗi ngay, nhãn tiếng Việt và luồng chuyển nằm tập trung một chỗ. Trait `HasOptions` dùng chung hàm `options()` cho cả 4 enum.
9. **Trait `HasSlug`**: slug tự sinh khi lưu nếu để trống, trùng thì thêm `-2`, `-3`. `Str::slug()` bỏ dấu tiếng Việt: "Đầm dự tiệc" → `dam-du-tiec`.
10. **Mã đơn `BL` + yymmdd + 5 ký tự** (VD `BL261014CP79J`), bỏ các ký tự dễ nhầm O/0, I/1. URL dùng mã này thay cho id 1, 2, 3 nên người khác không đoán được số đơn.
11. **`Model::preventLazyLoading()`** bật khi phát triển: lặp danh sách mà quên `with()` sẽ báo lỗi `LazyLoadingViolationException` ngay, phát hiện N+1 query trước khi demo. **`preventSilentlyDiscardingAttributes()`**: gán cột ngoài `$fillable` sẽ báo lỗi thay vì âm thầm bỏ qua.
12. **Seeder dùng `forceCreate()`** (bỏ qua `$fillable`) để ghi được `created_at` theo lịch sử 6 tháng. Chỉ dùng trong seeder vì dữ liệu do nhóm tự viết, không đến từ người dùng.
13. **`fake()->seed(20261014)`**: máy nào chạy cũng ra cùng khách hàng, tồn kho, đơn hàng, đánh giá; chỉ ngày giờ dịch theo ngày chạy lệnh. Đã kiểm tra bằng cách seed 2 lần và so mã băm dữ liệu.
14. **Cú pháp model cổ điển**: Laravel 13 có thêm attribute `#[Fillable]`, `#[Scope]`, nhưng nhóm dùng `$fillable`, `scopeActive()` cho khớp giáo trình; hai cách tương đương nhau.

## 5. Dữ liệu mẫu

| Tài khoản | Email | Mật khẩu | Ghi chú |
|---|---|---|---|
| Quản trị | admin@bloomie.test | 12345678 | role = admin |
| Khách demo | khach@bloomie.test | 12345678 | Có 5 đơn đủ trạng thái, 5 sản phẩm yêu thích, 2 đánh giá |
| 9 khách khác | `<tên>.<số>@example.com` | 12345678 | Tên nữ tiếng Việt, địa chỉ 2 cấp sau sáp nhập 2025 |

| Bảng | Số dòng | Ghi chú |
|---|---|---|
| categories | 31 | 8 danh mục gốc, 23 danh mục con |
| products | 40 | 11 nổi bật, 14 đang giảm giá, 8 hàng mới (tạo trong 20 ngày) |
| product_images | 128 | 4 ảnh cho sản phẩm nổi bật, 2 cho phụ kiện, 3 cho còn lại |
| product_variants | 286 | 11 biến thể hết hàng, 34 biến thể dưới 5 sản phẩm |
| coupons | 3 | BLOOMIE10 (10%, tối đa 100.000₫, đơn từ 300.000₫), FREESHIP (30.000₫, đơn từ 199.000₫), SUMMER50K (50.000₫, đơn từ 599.000₫) |
| orders | 49 | 4 chờ xác nhận, 2 đã xác nhận, 4 đang giao, 32 hoàn thành, 7 đã hủy |
| order_items | 87 | Sản phẩm nổi bật được chọn nhiều gấp 3 để mục "Bán chạy" rõ ràng |
| reviews | 30 | Chỉ từ đơn hoàn thành; 2 đánh giá spam đang bị ẩn |
| wishlists | 24 | |
| contacts | 6 | 3 đã đọc, 3 chưa đọc |

Doanh thu đơn hoàn thành tăng dần qua 6 tháng (khoảng 4 triệu tháng đầu tới hơn 11 triệu tháng hiện tại), mỗi tháng có đúng 1 đơn hủy, để biểu đồ dashboard ở Giai đoạn 5 có số liệu rõ ràng. Khách demo luôn còn 1 đơn hoàn thành chưa đánh giá để trình diễn chức năng viết đánh giá.

## 6. Ảnh mẫu

Seeder ưu tiên ảnh thật trong `public/images/seed/`; thiếu thì dùng `https://picsum.photos/seed/{slug}-{n}/600/800`. Định dạng jpg, jpeg, png hoặc webp; nên dùng ảnh dọc tỉ lệ 3:4.

| Loại | Đặt file tại | Ví dụ |
|---|---|---|
| Danh mục | `public/images/seed/categories/{slug}.jpg` | `categories/vay-dam.jpg` |
| Sản phẩm, đúng từng món | `public/images/seed/products/{slug-san-pham}-1.jpg`, `-2.jpg`… | `products/dam-lua-hai-day-dang-suong-1.jpg` |
| Sản phẩm, nhanh theo danh mục gốc | `public/images/seed/products/{slug-danh-muc-goc}/*.jpg` | `products/ao/01.jpg`, ảnh chia xoay vòng cho các sản phẩm thuộc "Áo" |

Slug sản phẩm xem bằng lệnh `php artisan tinker --execute 'echo App\Models\Product::pluck("slug")->implode(PHP_EOL);'`. Đặt ảnh xong chạy lại `php artisan migrate:fresh --seed`; dòng thông báo của ProductSeeder cho biết bao nhiêu sản phẩm đã dùng ảnh thật.

## 7. Từ điển dữ liệu

Sinh tự động từ `information_schema` của MySQL sau khi chạy migration, nên luôn khớp với CSDL thật. Cột "Khóa ngoại" ghi bảng được tham chiếu và hành động khi xóa.

### users

| Cột | Kiểu | NULL | Mặc định | Khóa | Khóa ngoại | Ghi chú |
|---|---|---|---|---|---|---|
| id | bigint unsigned | Không |  | PK |  |  |
| name | varchar(100) | Không |  |  |  |  |
| email | varchar(255) | Không |  | UNIQUE |  |  |
| phone | varchar(20) | Có |  |  |  |  |
| address | varchar(255) | Có |  |  |  |  |
| password | varchar(255) | Không |  |  |  |  |
| role | enum('customer','admin') | Không | customer |  |  |  |
| is_active | tinyint(1) | Không | 1 |  |  |  |
| remember_token | varchar(100) | Có |  |  |  |  |
| created_at | timestamp | Có |  |  |  |  |
| updated_at | timestamp | Có |  |  |  |  |

### categories

| Cột | Kiểu | NULL | Mặc định | Khóa | Khóa ngoại | Ghi chú |
|---|---|---|---|---|---|---|
| id | bigint unsigned | Không |  | PK |  |  |
| name | varchar(100) | Không |  |  |  |  |
| slug | varchar(120) | Không |  | UNIQUE |  |  |
| parent_id | bigint unsigned | Có |  | INDEX | categories.id (RESTRICT) |  |
| image | varchar(255) | Có |  |  |  |  |
| sort_order | int unsigned | Không | 0 |  |  |  |
| created_at | timestamp | Có |  |  |  |  |
| updated_at | timestamp | Có |  |  |  |  |

### products

| Cột | Kiểu | NULL | Mặc định | Khóa | Khóa ngoại | Ghi chú |
|---|---|---|---|---|---|---|
| id | bigint unsigned | Không |  | PK |  |  |
| category_id | bigint unsigned | Không |  | INDEX | categories.id (RESTRICT) |  |
| name | varchar(150) | Không |  |  |  |  |
| slug | varchar(180) | Không |  | UNIQUE |  |  |
| description | text | Có |  |  |  |  |
| material | text | Có |  |  |  | Chất liệu và hướng dẫn bảo quản |
| price | decimal(12,0) | Không |  |  |  | Giá gốc (đồng) |
| sale_price | decimal(12,0) | Có |  |  |  | Giá khuyến mãi, NULL = không giảm |
| thumbnail | varchar(255) | Có |  |  |  | Ảnh đại diện = ảnh đầu tiên, đọc nhanh ở trang danh sách |
| is_featured | tinyint(1) | Không | 0 |  |  |  |
| is_active | tinyint(1) | Không | 1 | INDEX |  |  |
| created_at | timestamp | Có |  |  |  |  |
| updated_at | timestamp | Có |  |  |  |  |

### product_images

| Cột | Kiểu | NULL | Mặc định | Khóa | Khóa ngoại | Ghi chú |
|---|---|---|---|---|---|---|
| id | bigint unsigned | Không |  | PK |  |  |
| product_id | bigint unsigned | Không |  | INDEX | products.id (CASCADE) |  |
| path | varchar(255) | Không |  |  |  | URL đầy đủ, đường dẫn trong public/ hoặc trong storage/app/public |
| sort_order | int unsigned | Không | 0 |  |  |  |

### product_variants

| Cột | Kiểu | NULL | Mặc định | Khóa | Khóa ngoại | Ghi chú |
|---|---|---|---|---|---|---|
| id | bigint unsigned | Không |  | PK |  |  |
| product_id | bigint unsigned | Không |  | INDEX | products.id (CASCADE) |  |
| size | enum('S','M','L','XL','Free') | Không |  |  |  |  |
| color | varchar(50) | Không |  |  |  |  |
| color_hex | varchar(7) | Không | #CCCCCC |  |  |  |
| sku | varchar(50) | Không |  | UNIQUE |  | Mã kho, VD BL001-M-HONGPHAN |
| stock | int unsigned | Không | 0 |  |  |  |

### wishlists

| Cột | Kiểu | NULL | Mặc định | Khóa | Khóa ngoại | Ghi chú |
|---|---|---|---|---|---|---|
| user_id | bigint unsigned | Không |  | PK | users.id (CASCADE) |  |
| product_id | bigint unsigned | Không |  | PK | products.id (CASCADE) |  |
| created_at | timestamp | Không | CURRENT_TIMESTAMP |  |  |  |

### coupons

| Cột | Kiểu | NULL | Mặc định | Khóa | Khóa ngoại | Ghi chú |
|---|---|---|---|---|---|---|
| id | bigint unsigned | Không |  | PK |  |  |
| code | varchar(30) | Không |  | UNIQUE |  |  |
| type | enum('percent','fixed') | Không |  |  |  |  |
| value | decimal(12,0) | Không |  |  |  | percent: số phần trăm (10 = 10%); fixed: số tiền (50000) |
| max_discount | decimal(12,0) | Có |  |  |  | Trần số tiền giảm cho loại percent |
| min_order | decimal(12,0) | Không | 0 |  |  | Tạm tính tối thiểu để dùng mã |
| max_uses | int unsigned | Có |  |  |  | NULL = không giới hạn lượt dùng |
| used_count | int unsigned | Không | 0 |  |  |  |
| starts_at | datetime | Có |  |  |  |  |
| expires_at | datetime | Có |  |  |  |  |
| is_active | tinyint(1) | Không | 1 |  |  |  |

### orders

| Cột | Kiểu | NULL | Mặc định | Khóa | Khóa ngoại | Ghi chú |
|---|---|---|---|---|---|---|
| id | bigint unsigned | Không |  | PK |  |  |
| user_id | bigint unsigned | Không |  | INDEX | users.id (RESTRICT) |  |
| code | varchar(20) | Không |  | UNIQUE |  | Mã đơn hiển thị cho khách, VD BL261014K7Q2M |
| receiver_name | varchar(100) | Không |  |  |  |  |
| phone | varchar(20) | Không |  |  |  |  |
| address | varchar(255) | Không |  |  |  |  |
| note | text | Có |  |  |  |  |
| subtotal | decimal(12,0) | Không |  |  |  | Tổng tiền hàng |
| discount | decimal(12,0) | Không | 0 |  |  |  |
| shipping_fee | decimal(12,0) | Không | 0 |  |  |  |
| total | decimal(12,0) | Không |  |  |  | subtotal - discount + shipping_fee |
| coupon_id | bigint unsigned | Có |  | INDEX | coupons.id (SET NULL) |  |
| payment_method | enum('cod','bank_transfer') | Không | cod |  |  |  |
| is_paid | tinyint(1) | Không | 0 |  |  |  |
| status | enum('pending','confirmed','shipping','completed','cancelled') | Không | pending | INDEX |  |  |
| cancelled_reason | varchar(255) | Có |  |  |  |  |
| created_at | timestamp | Có |  | INDEX |  |  |
| updated_at | timestamp | Có |  |  |  |  |

### order_items

| Cột | Kiểu | NULL | Mặc định | Khóa | Khóa ngoại | Ghi chú |
|---|---|---|---|---|---|---|
| id | bigint unsigned | Không |  | PK |  |  |
| order_id | bigint unsigned | Không |  | INDEX | orders.id (CASCADE) |  |
| product_variant_id | bigint unsigned | Có |  | INDEX | product_variants.id (SET NULL) |  |
| product_name | varchar(150) | Không |  |  |  |  |
| size | varchar(10) | Không |  |  |  |  |
| color | varchar(50) | Không |  |  |  |  |
| thumbnail | varchar(255) | Có |  |  |  |  |
| price | decimal(12,0) | Không |  |  |  | Đơn giá tại thời điểm đặt hàng |
| quantity | int unsigned | Không |  |  |  |  |

### reviews

| Cột | Kiểu | NULL | Mặc định | Khóa | Khóa ngoại | Ghi chú |
|---|---|---|---|---|---|---|
| id | bigint unsigned | Không |  | PK |  |  |
| user_id | bigint unsigned | Không |  | INDEX | users.id (CASCADE) |  |
| product_id | bigint unsigned | Không |  | INDEX | products.id (CASCADE) |  |
| rating | tinyint unsigned | Không |  |  |  | 1 đến 5 sao |
| comment | text | Có |  |  |  |  |
| is_visible | tinyint(1) | Không | 1 |  |  | Admin có thể ẩn đánh giá spam |
| created_at | timestamp | Có |  |  |  |  |
| updated_at | timestamp | Có |  |  |  |  |

### contacts

| Cột | Kiểu | NULL | Mặc định | Khóa | Khóa ngoại | Ghi chú |
|---|---|---|---|---|---|---|
| id | bigint unsigned | Không |  | PK |  |  |
| name | varchar(100) | Không |  |  |  |  |
| email | varchar(255) | Không |  |  |  |  |
| phone | varchar(20) | Có |  |  |  |  |
| message | text | Không |  |  |  |  |
| is_read | tinyint(1) | Không | 0 |  |  |  |
| created_at | timestamp | Có |  |  |  |  |
| updated_at | timestamp | Có |  |  |  |  |
