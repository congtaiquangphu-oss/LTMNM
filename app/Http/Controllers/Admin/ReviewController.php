<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kiểm duyệt đánh giá: lọc, ẩn/hiện, xóa. · [TV4]
 */
class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $filters = Validator::make($request->query(), [
            'q' => ['nullable', 'string', 'max:100'],
            'visibility' => ['nullable', Rule::in(['visible', 'hidden'])],
            'rating' => ['nullable', 'integer', 'between:1,5'],
        ])->valid();

        $reviews = Review::query()
            ->with(['user', 'product'])
            ->when($filters['q'] ?? null, function (Builder $query, string $keyword): void {
                $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $keyword).'%';
                $query->where(fn (Builder $inner) => $inner
                    ->whereHas('product', fn (Builder $product) => $product->where('name', 'like', $pattern))
                    ->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', $pattern))
                    ->orWhere('comment', 'like', $pattern));
            })
            ->when(($filters['visibility'] ?? null) === 'visible', fn (Builder $query) => $query->where('is_visible', true))
            ->when(($filters['visibility'] ?? null) === 'hidden', fn (Builder $query) => $query->where('is_visible', false))
            ->when($filters['rating'] ?? null, fn (Builder $query, $rating) => $query->where('rating', (int) $rating))
            ->latest()
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews.index', ['reviews' => $reviews, 'filters' => $filters]);
    }

    /**
     * is_visible không có trong $fillable của Review nên gán trực tiếp: chỉ thao tác này của admin được đổi.
     */
    public function toggle(Review $review): RedirectResponse
    {
        $review->is_visible = ! $review->is_visible;
        $review->save();

        return back()->with('success', $review->is_visible ? 'Đã hiện lại đánh giá.' : 'Đã ẩn đánh giá khỏi trang sản phẩm.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $review->delete();

        return back()->with('success', 'Đã xóa đánh giá.');
    }
}
