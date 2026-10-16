<?php

/**
 * Các hàm trợ giúp dùng chung toàn dự án Bloomie.
 *
 * File này được nạp tự động qua khai báo "autoload.files" trong composer.json,
 * nên có thể gọi format_vnd() ở bất kỳ đâu (Controller, Service, Blade).
 * Bọc trong function_exists() để không bị lỗi "Cannot redeclare" khi file
 * vô tình được require hai lần.
 */
if (! function_exists('format_vnd')) {
    /**
     * Định dạng số tiền theo kiểu Việt Nam: 350000 -> "350.000₫".
     *
     * VÌ SAO: giá trong CSDL lưu dạng số (decimal) để tính toán và sắp xếp;
     * chỉ khi hiển thị mới định dạng, tránh lưu chuỗi "350.000₫" vào bảng.
     */
    function format_vnd(int|float|string|null $amount, bool $withSymbol = true): string
    {
        $formatted = number_format((float) ($amount ?? 0), 0, ',', '.');

        return $withSymbol ? $formatted.'₫' : $formatted;
    }
}

if (! function_exists('discount_percent')) {
    /**
     * Tính phần trăm giảm giá (làm tròn) để hiện badge "-30%".
     * Trả về 0 nếu không có giá sale hoặc giá sale không nhỏ hơn giá gốc.
     */
    function discount_percent(int|float|string $price, int|float|string|null $salePrice): int
    {
        $price = (float) $price;
        $salePrice = (float) ($salePrice ?? 0);

        if ($price <= 0 || $salePrice <= 0 || $salePrice >= $price) {
            return 0;
        }

        return (int) round(($price - $salePrice) / $price * 100);
    }
}

if (! function_exists('image_url')) {
    /**
     * Đổi giá trị cột ảnh trong CSDL thành URL hiển thị. Cột ảnh có thể chứa 3 kiểu:
     *  - URL đầy đủ (https://picsum.photos/...)              → giữ nguyên
     *  - ảnh có sẵn trong thư mục public (images/seed/...)   → asset('images/seed/...')
     *  - ảnh admin upload vào storage/app/public (products/x) → asset('storage/products/x')
     * Không có ảnh thì trả ảnh placeholder để giao diện không bị vỡ khung.
     */
    function image_url(?string $path): string
    {
        if (blank($path)) {
            return asset('images/placeholder.svg');
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return asset('storage/'.ltrim($path, '/'));
    }
}

if (! function_exists('brand_image')) {
    /**
     * Ảnh trang trí (hero, lookbook, trang đăng nhập...): dùng ảnh thật nếu nhóm đã đặt file
     * vào thư mục public/, chưa có thì lấy ảnh picsum theo "hạt giống" cố định để giao diện không trống.
     * VD brand_image('images/hero/hero-1.jpg', 'bloomie-hero-1', 1600, 1000)
     */
    function brand_image(string $publicPath, string $picsumSeed, int $width = 1200, int $height = 1600): string
    {
        if (is_file(public_path($publicPath))) {
            return asset($publicPath);
        }

        return "https://picsum.photos/seed/{$picsumSeed}/{$width}/{$height}";
    }
}

if (! function_exists('versioned_asset')) {
    /**
     * URL file CSS/JS kèm "?v=<thời điểm sửa file>", VD /css/app.css?v=1760450000.
     *
     * VÌ SAO: trình duyệt lưu cache CSS/JS. Dự án không dùng Vite nên tự thêm phiên bản theo giờ sửa file:
     * sửa app.css là URL đổi, trình duyệt của cả nhóm tải bản mới thay vì dùng bản cũ trong cache.
     */
    function versioned_asset(string $path): string
    {
        $file = public_path($path);

        return asset($path).(is_file($file) ? '?v='.filemtime($file) : '');
    }
}

if (! function_exists('wishlist_product_ids')) {
    /**
     * Id các sản phẩm khách đang đăng nhập đã thả tim, để tô đỏ trái tim trên thẻ sản phẩm. · [TV2]
     *
     * VÌ SAO lưu vào request->attributes: trang có 40 thẻ sản phẩm thì hàm được gọi 40 lần,
     * nhưng chỉ lần đầu truy vấn CSDL, các lần sau đọc lại kết quả đã lưu trên chính request này.
     *
     * @return list<int>
     */
    function wishlist_product_ids(): array
    {
        $request = request();

        if (! $request->attributes->has('wishlist_product_ids')) {
            $request->attributes->set('wishlist_product_ids', auth()->check()
                ? auth()->user()->wishlistProducts()->pluck('products.id')->map(fn ($id): int => (int) $id)->all()
                : []);
        }

        return $request->attributes->get('wishlist_product_ids');
    }
}

if (! function_exists('active_class')) {
    /**
     * Trả về class CSS khi route hiện tại khớp mẫu, dùng để tô đậm menu đang mở.
     * Ví dụ: <a class="{{ active_class('admin.products.*') }}">
     */
    function active_class(string|array $routePatterns, string $class = 'active'): string
    {
        return request()->routeIs($routePatterns) ? $class : '';
    }
}
