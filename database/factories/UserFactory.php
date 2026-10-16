<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * Mật khẩu băm 1 lần rồi dùng lại cho mọi user, vì bcrypt cố tình chạy chậm.
     */
    protected static ?string $password;

    /**
     * Đầu số di động Việt Nam đang dùng (Viettel, Vinaphone, Mobifone...).
     */
    private const PHONE_PREFIXES = [
        '032', '033', '034', '035', '036', '037', '038', '039',
        '070', '076', '077', '078', '079',
        '081', '082', '083', '084', '085', '086', '088', '089',
        '090', '091', '093', '094', '096', '097', '098',
    ];

    /**
     * Địa chỉ viết theo đơn vị hành chính 2 cấp (sau sáp nhập 7/2025): đường, phường, tỉnh/thành.
     *
     * @var list<array{0: string, 1: string, 2: string}>
     */
    private const PLACES = [
        ['Lê Lợi', 'Phường Sài Gòn', 'TP. Hồ Chí Minh'],
        ['Hai Bà Trưng', 'Phường Tân Định', 'TP. Hồ Chí Minh'],
        ['Nguyễn Thị Minh Khai', 'Phường Bến Thành', 'TP. Hồ Chí Minh'],
        ['Võ Văn Tần', 'Phường Xuân Hòa', 'TP. Hồ Chí Minh'],
        ['Cách Mạng Tháng Tám', 'Phường Bàn Cờ', 'TP. Hồ Chí Minh'],
        ['Phan Xích Long', 'Phường Cầu Kiệu', 'TP. Hồ Chí Minh'],
        ['Phan Đăng Lưu', 'Phường Gia Định', 'TP. Hồ Chí Minh'],
        ['Xô Viết Nghệ Tĩnh', 'Phường Bình Thạnh', 'TP. Hồ Chí Minh'],
        ['Lê Trọng Tấn', 'Phường Tây Thạnh', 'TP. Hồ Chí Minh'],
        ['Lũy Bán Bích', 'Phường Phú Thạnh', 'TP. Hồ Chí Minh'],
        ['Quang Trung', 'Phường Gò Vấp', 'TP. Hồ Chí Minh'],
        ['Võ Văn Ngân', 'Phường Thủ Đức', 'TP. Hồ Chí Minh'],
        ['Cộng Hòa', 'Phường Tân Sơn Nhất', 'TP. Hồ Chí Minh'],
        ['Nguyễn Thị Thập', 'Phường Tân Hưng', 'TP. Hồ Chí Minh'],
        ['Xuân Thủy', 'Phường Cầu Giấy', 'Hà Nội'],
        ['Đội Cấn', 'Phường Ngọc Hà', 'Hà Nội'],
        ['Bạch Đằng', 'Phường Hải Châu', 'TP. Đà Nẵng'],
    ];

    private const LAST_NAMES = [
        'Nguyễn', 'Trần', 'Lê', 'Phạm', 'Hoàng', 'Huỳnh', 'Phan', 'Vũ',
        'Võ', 'Đặng', 'Bùi', 'Đỗ', 'Hồ', 'Ngô', 'Dương', 'Lý',
    ];

    /**
     * Tên nữ (đệm + tên) phổ biến, đúng chân dung khách hàng mục tiêu nữ 18–30 tuổi.
     */
    private const FEMALE_GIVEN_NAMES = [
        'Ngọc Hân', 'Thu Trang', 'Minh Thư', 'Bảo Ngọc', 'Khánh Linh', 'Hà My', 'Phương Thảo',
        'Diệu Linh', 'Quỳnh Anh', 'Thanh Hương', 'Mai Phương', 'Gia Hân', 'Yến Nhi', 'Tường Vy',
        'Hoài An', 'Ngọc Diệp', 'Thảo Vy', 'Kim Ngân', 'Cẩm Tú', 'Bích Ngọc', 'Thùy Dương', 'An Nhiên',
    ];

    /**
     * Email suy ra từ tên cho dễ nhìn (VD tran.khanh.linh.27@example.com).
     * Dùng tên miền example.com, tên miền dành riêng cho ví dụ nên không trùng email thật của ai.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = static::vietnameseFemaleName();

        return [
            'name' => $name,
            'email' => Str::slug($name, '.').'.'.fake()->unique()->numberBetween(10, 999).'@example.com',
            'phone' => static::vietnamesePhone(),
            'address' => static::vietnameseAddress(),
            'password' => static::$password ??= Hash::make('12345678'),
            'role' => UserRole::Customer,
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes): array => [
            'role' => UserRole::Admin,
        ]);
    }

    /**
     * Tài khoản bị khóa (dùng khi test middleware EnsureUserIsActive).
     */
    public function inactive(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_active' => false,
        ]);
    }

    /**
     * VD "Trần Khánh Linh".
     */
    public static function vietnameseFemaleName(): string
    {
        return fake()->randomElement(self::LAST_NAMES).' '.fake()->randomElement(self::FEMALE_GIVEN_NAMES);
    }

    /**
     * Số di động 10 chữ số đúng đầu số nhà mạng, VD 0912345678.
     */
    public static function vietnamesePhone(): string
    {
        return fake()->randomElement(self::PHONE_PREFIXES).fake()->numerify('#######');
    }

    /**
     * VD "125 Phan Xích Long, Phường Cầu Kiệu, TP. Hồ Chí Minh".
     */
    public static function vietnameseAddress(): string
    {
        [$street, $ward, $city] = fake()->randomElement(self::PLACES);

        return fake()->numberBetween(1, 299).' '.$street.', '.$ward.', '.$city;
    }
}
