<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductSuggestionResource;
use App\Services\ProductCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * API gợi ý cho ô tìm kiếm toàn màn hình (search.js gọi sau mỗi lần gõ, chờ 300ms). · [TV2]
 */
class SearchController extends Controller
{
    public function suggest(Request $request, ProductCatalogService $catalog): JsonResponse
    {
        $keyword = Str::limit(trim((string) $request->query('q')), 100, '');

        // Dưới 2 ký tự thì kết quả quá rộng, chưa cần truy vấn CSDL
        if (mb_strlen($keyword) < 2) {
            return response()->json(['items' => [], 'total' => 0, 'all_url' => route('products.index')]);
        }

        return response()->json([
            'items' => ProductSuggestionResource::collection($catalog->suggest($keyword)),
            'total' => $catalog->countMatching($keyword),
            'all_url' => route('products.index', ['q' => $keyword]),
        ]);
    }
}
