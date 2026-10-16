<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Services\ProductCatalogService;
use Illuminate\View\View;

/**
 * Trang chủ. · [TV2]
 * Nội dung tĩnh (ảnh hero, lookbook, Instagram) khai báo trong config/home.php,
 * nội dung động (sản phẩm, danh mục) lấy qua ProductCatalogService.
 */
class HomeController extends Controller
{
    public function index(ProductCatalogService $catalog): View
    {
        return view('client.home', [
            'heroSlides' => config('home.hero_slides'),
            'featuredCategories' => $catalog->featuredCategories(5),
            'newArrivals' => $catalog->newArrivals(10),
            'looks' => $catalog->lookbook(config('home.lookbook')),
            'flashSaleProducts' => $catalog->flashSale(4),
            // Flash sale theo ngày: đếm ngược tới 23:59:59 hôm nay
            'flashSaleSecondsLeft' => (int) now()->diffInSeconds(now()->endOfDay()),
            'bestSellers' => $catalog->bestSellers(8),
            'instagramPosts' => config('home.instagram'),
        ]);
    }
}
