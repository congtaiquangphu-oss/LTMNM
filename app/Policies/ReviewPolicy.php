<?php

namespace App\Policies;

use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Builder;

/**
 * Quyền viết và sửa đánh giá sản phẩm. · [TV3]
 *
 * Gắn ở route: ->can('create', [Review::class, 'product']) và ->can('update', 'review').
 * Trả về Response::deny('lý do') thay cho false để trang 403 và form đánh giá hiện đúng lý do bằng tiếng Việt.
 * Quản trị viên ẩn/hiện đánh giá ở khu vực /admin (Giai đoạn 5), không đi qua policy này.
 */
class ReviewPolicy
{
    /**
     * Chỉ khách có đơn HOÀN THÀNH chứa sản phẩm này mới được đánh giá, và mỗi người chỉ 1 đánh giá/sản phẩm.
     * VÌ SAO: đánh giá từ người thật sự đã nhận hàng thì đáng tin, chặn được đánh giá ảo.
     */
    public function create(User $user, Product $product): Response
    {
        if ($user->reviews()->where('product_id', $product->id)->exists()) {
            return Response::deny('Bạn đã đánh giá sản phẩm này rồi, hãy sửa đánh giá cũ nhé.');
        }

        // Đơn hoàn thành nào có dòng hàng thuộc một biến thể của sản phẩm này (2 tầng EXISTS lồng nhau)
        $hasReceived = $user->orders()
            ->completed()
            ->whereHas('items.variant', fn (Builder $variant) => $variant->where('product_id', $product->id))
            ->exists();

        return $hasReceived
            ? Response::allow()
            : Response::deny('Chỉ khách đã nhận hàng thành công mới đánh giá được sản phẩm này.');
    }

    public function update(User $user, Review $review): Response
    {
        return $review->user()->is($user)
            ? Response::allow()
            : Response::deny('Bạn chỉ sửa được đánh giá của chính mình.');
    }
}
