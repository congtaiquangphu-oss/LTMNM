<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Các cột được phép gán hàng loạt bằng create(), fill(), update().
     *
     * VÌ SAO không có role và is_active: nếu có, kẻ xấu chỉ cần thêm <input name="role" value="admin">
     * vào form đăng ký là thành admin (lỗ hổng mass assignment). Hai cột này chỉ được đổi bằng
     * cách gán trực tiếp ($user->is_active = false) trong code của admin.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'address',
        'password',
    ];

    /**
     * Không bao giờ xuất ra khi chuyển model thành JSON/mảng.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Gán $user->password = '12345678' thì Laravel tự băm bằng bcrypt trước khi lưu
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Sản phẩm yêu thích: quan hệ nhiều - nhiều qua bảng trung gian wishlists.
     */
    public function wishlistProducts(): BelongsToMany
    {
        return $this->belongsToMany(Product::class, 'wishlists')->withPivot('created_at');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    /**
     * Chỉ lấy tài khoản khách hàng: User::customers()->count().
     */
    public function scopeCustomers(Builder $query): void
    {
        $query->where('role', UserRole::Customer);
    }
}
