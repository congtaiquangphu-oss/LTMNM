<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Chạy bằng lệnh: php artisan migrate:fresh --seed
     *
     * Đã bỏ trait WithoutModelEvents mà Laravel thêm sẵn: trait đó tắt sự kiện model khi seed,
     * trong khi Category và Product cần sự kiện "saving" để tự sinh slug.
     */
    public function run(): void
    {
        // Cố định "hạt giống" ngẫu nhiên: máy nào chạy cũng ra cùng khách hàng, tồn kho, đơn hàng,
        // đánh giá (chỉ ngày giờ dịch theo ngày chạy lệnh), nên cả nhóm demo và chụp ảnh báo cáo
        // trên cùng một bộ dữ liệu.
        fake()->seed(20261014);

        // Thứ tự quan trọng: bảng được tham chiếu (users, categories, products) phải có dữ liệu trước
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            ProductSeeder::class,
            CouponSeeder::class,
            OrderSeeder::class,
            ReviewSeeder::class,
            WishlistSeeder::class,
            ContactSeeder::class,
        ]);
    }
}
