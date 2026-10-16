<?php

namespace App\Providers;

use App\Enums\OrderStatus;
use App\Models\Category;
use App\Models\Contact;
use App\Models\Order;
use App\Models\Review;
use App\Services\CartService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Hai "lưới an toàn" chỉ bật khi đang phát triển (APP_ENV khác production):
        // - preventLazyLoading: lặp qua danh sách mà quên with() sẽ báo lỗi ngay,
        //   giúp phát hiện N+1 query trước khi demo thay vì để trang chạy chậm.
        // - preventSilentlyDiscardingAttributes: gán một cột không có trong $fillable sẽ báo lỗi
        //   thay vì bị bỏ qua trong im lặng, nên quên khai báo $fillable là thấy ngay.
        $isDevelopment = ! $this->app->isProduction();

        Model::preventLazyLoading($isDevelopment);
        Model::preventSilentlyDiscardingAttributes($isDevelopment);

        // Link phân trang dùng class của Bootstrap 5 (mặc định Laravel dùng Tailwind)
        Paginator::useBootstrapFive();

        $this->shareLayoutData();
    }

    /**
     * View Composer: tự gửi dữ liệu dùng chung cho layout mỗi khi layout được render,
     * để không controller nào phải tự truy vấn danh mục menu hay đếm giỏ hàng. · [TV1]
     */
    private function shareLayoutData(): void
    {
        View::composer('layouts.app', function ($view): void {
            $view->with([
                // 2 truy vấn cố định nhờ with('children'): 1 lấy danh mục gốc, 1 lấy toàn bộ danh mục con
                'menuCategories' => Category::roots()->ordered()->with('children')->get(),
                // Số trên biểu tượng giỏ: chỉ cộng số lượng trong session, không truy vấn CSDL. · GĐ4 · TV3
                'cartCount' => app(CartService::class)->count(),
            ]);
        });

        // Form đánh giá cuối trang chi tiết sản phẩm. · GĐ4 · TV3
        // userReview: đánh giá khách đã viết (có thì hiện form sửa).
        // reviewPermission: kết quả ReviewPolicy::create kèm lý do, để form hiện đúng câu giải thích khi chưa được viết.
        View::composer('client.products._review-form', function ($view): void {
            $user = auth()->user();
            $product = $view->getData()['product'];
            $userReview = $user?->reviews()->where('product_id', $product->id)->first();

            $view->with([
                'userReview' => $userReview,
                'reviewPermission' => $user !== null && $userReview === null
                    ? Gate::forUser($user)->inspect('create', [Review::class, $product])
                    : null,
            ]);
        });

        View::composer('layouts.admin', function ($view): void {
            $view->with([
                'pendingOrdersCount' => Order::where('status', OrderStatus::Pending)->count(),
                'unreadContactsCount' => Contact::unread()->count(),
            ]);
        });
    }
}
