<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;

class WishlistSeeder extends Seeder
{
    public function run(): void
    {
        $productIds = Product::pluck('id')->all();
        $demoCustomer = User::where('email', 'khach@bloomie.test')->firstOrFail();

        // Khách demo có sẵn 5 sản phẩm yêu thích để trang /yeu-thich không trống khi trình diễn.
        // attach() chèn dòng vào bảng trung gian wishlists; created_at do CSDL tự điền.
        $demoCustomer->wishlistProducts()->attach(fake()->randomElements($productIds, 5));

        $otherCustomers = User::customers()->whereKeyNot($demoCustomer->id)->get();

        foreach ($otherCustomers as $customer) {
            $customer->wishlistProducts()->attach(
                fake()->randomElements($productIds, fake()->numberBetween(0, 4))
            );
        }
    }
}
