<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * 1 quản trị viên + 10 khách hàng (1 tài khoản demo cố định + 9 tài khoản ngẫu nhiên).
     * Mọi tài khoản đều có mật khẩu 12345678.
     */
    public function run(): void
    {
        $joinedAt = now()->subMonths(8);

        User::factory()->admin()->create([
            'name' => 'Quản trị Bloomie',
            'email' => 'admin@bloomie.test',
            'phone' => '0909000000',
            'address' => '140 Lê Trọng Tấn, Phường Tây Thạnh, TP. Hồ Chí Minh',
            'password' => '12345678',
            'created_at' => $joinedAt,
            'updated_at' => $joinedAt,
        ]);

        // Tài khoản khách dùng khi demo: OrderSeeder tạo sẵn đơn đủ trạng thái cho tài khoản này
        User::factory()->create([
            'name' => 'Nguyễn Ngọc Lan Anh',
            'email' => 'khach@bloomie.test',
            'phone' => '0912345678',
            'address' => '25 Phan Xích Long, Phường Cầu Kiệu, TP. Hồ Chí Minh',
            'password' => '12345678',
            'created_at' => $joinedAt,
            'updated_at' => $joinedAt,
        ]);

        // Ngày đăng ký rải trong 7–8 tháng trước, tức là trước mọi đơn hàng mẫu
        User::factory()
            ->count(9)
            ->state(function (): array {
                $registeredAt = now()->subDays(fake()->numberBetween(200, 240));

                return ['created_at' => $registeredAt, 'updated_at' => $registeredAt];
            })
            ->create();
    }
}
