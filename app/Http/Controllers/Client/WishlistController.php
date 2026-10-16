<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\ProductCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Sản phẩm yêu thích (bảng trung gian wishlists, quan hệ nhiều - nhiều User ↔ Product). · [TV3]
 * Cần đăng nhập: khách vãng lai bấm trái tim nhận lỗi 401, wishlist.js đưa tới trang đăng nhập.
 */
class WishlistController extends Controller
{
    public function index(Request $request): View
    {
        $products = $request->user()->wishlistProducts()
            ->active()
            // Nạp sẵn ảnh và biến thể cho <x-product-card>: không phát sinh truy vấn theo từng thẻ (N+1)
            ->with(ProductCatalogService::CARD_RELATIONS)
            ->orderByPivot('created_at', 'desc')
            ->paginate(12);

        return view('client.wishlist.index', ['products' => $products]);
    }

    public function toggle(Request $request, Product $product): JsonResponse
    {
        abort_unless($product->is_active, 404);

        // toggle(): đã có dòng (user_id, product_id) thì xóa, chưa có thì thêm, trả về id đã thêm và đã xóa
        $changes = $request->user()->wishlistProducts()->toggle($product->id);
        $isActive = $changes['attached'] !== [];

        return response()->json([
            'active' => $isActive,
            'message' => $isActive
                ? "Đã thêm {$product->name} vào danh sách yêu thích."
                : "Đã bỏ {$product->name} khỏi danh sách yêu thích.",
        ]);
    }
}
