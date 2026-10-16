<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\Client\ReviewRequest;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;

/**
 * Viết và sửa đánh giá sản phẩm. · [TV3]
 * Quyền do ReviewPolicy kiểm tra ở route, nên tới được đây là khách đã đủ điều kiện.
 */
class ReviewController extends Controller
{
    public function store(ReviewRequest $request, Product $product): RedirectResponse
    {
        // createOrFirst: lỡ gửi form 2 lần cùng lúc thì lần sau gặp ràng buộc unique(user_id, product_id)
        // và lấy lại đánh giá vừa tạo, không báo lỗi 500
        $request->user()->reviews()->createOrFirst(
            ['product_id' => $product->id],
            $request->validated(),
        );

        return redirect()->to(route('products.show', $product).'#reviews')
            ->with('success', 'Cảm ơn bạn đã đánh giá! Chia sẻ của bạn giúp các cô gái khác chọn đồ dễ hơn.');
    }

    public function update(ReviewRequest $request, Review $review): RedirectResponse
    {
        $review->update($request->validated());
        $review->load('product');

        return redirect()->to(route('products.show', $review->product).'#reviews')
            ->with('success', 'Đã cập nhật đánh giá của bạn.');
    }
}
