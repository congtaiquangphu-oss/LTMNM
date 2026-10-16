<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Số liệu cho trang Tổng quan của quản trị. · [TV4]
 *
 * Quy tắc chung: DOANH THU chỉ tính từ đơn có status = 'completed' (đơn chờ, đang giao có thể còn bị hủy).
 * Các truy vấn thống kê viết bằng Query Builder (JOIN + GROUP BY) để thể hiện kiến thức SQL của chương 3;
 * câu SQL thuần tương đương được ghi ngay trên mỗi truy vấn.
 */
class DashboardService
{
    /**
     * 4 thẻ số liệu đầu trang.
     *
     * VÌ SAO so sánh "cùng kỳ": ngày 15 mà đem nửa tháng này so với CẢ tháng trước thì tháng nào cũng như đang
     * giảm một nửa. So từ ngày 1 tới cùng ngày, cùng giờ của tháng trước mới công bằng.
     *
     * @return array{revenue_this_month: int, revenue_last_month: int, revenue_change: float|null, pending_orders: int, customers: int, low_stock_variants: int}
     */
    public function summaryCards(): array
    {
        $now = now();
        $thisMonth = $this->completedRevenueBetween($now->copy()->startOfMonth(), $now);
        // subMonthNoOverflow: ngày 31/3 lùi 1 tháng thành 28/2 (hoặc 29/2), không bị tràn sang 3/3
        $lastMonth = $this->completedRevenueBetween(
            $now->copy()->subMonthNoOverflow()->startOfMonth(),
            $now->copy()->subMonthNoOverflow(),
        );

        return [
            'revenue_this_month' => $thisMonth,
            'revenue_last_month' => $lastMonth,
            'revenue_change' => $lastMonth > 0 ? round(($thisMonth - $lastMonth) / $lastMonth * 100, 1) : null,
            'pending_orders' => Order::query()->where('status', OrderStatus::Pending)->count(),
            'customers' => User::customers()->count(),
            // Chỉ đếm biến thể của sản phẩm đang bán: sản phẩm đã ẩn có hết hàng cũng không cần nhập thêm
            'low_stock_variants' => ProductVariant::query()
                ->lowStock()
                ->whereHas('product', fn (Builder $product) => $product->where('is_active', true))
                ->count(),
        ];
    }

    /**
     * Doanh thu từng tháng trong $months tháng gần nhất (tính cả tháng này), cho biểu đồ đường.
     * Tháng không có đơn hoàn thành vẫn có mặt với doanh thu 0 để trục thời gian không bị khuyết.
     *
     * SQL thuần (MySQL):
     *   SELECT DATE_FORMAT(created_at, '%Y-%m') AS month, SUM(total) AS revenue
     *   FROM orders
     *   WHERE status = 'completed' AND created_at >= '2026-05-01 00:00:00'
     *   GROUP BY month
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    public function revenueByMonth(int $months = 6): array
    {
        $start = now()->startOfMonth()->subMonthsNoOverflow($months - 1);

        $revenueByMonth = DB::table('orders')
            ->selectRaw($this->monthExpression('created_at').' AS month')
            ->selectRaw('SUM(total) AS revenue')
            ->where('status', OrderStatus::Completed->value)
            ->where('created_at', '>=', $start)
            ->groupBy('month')
            ->pluck('revenue', 'month');

        $labels = [];
        $values = [];

        for ($offset = 0; $offset < $months; $offset++) {
            $month = $start->copy()->addMonthsNoOverflow($offset);
            $labels[] = 'T'.$month->month.'/'.$month->year;
            $values[] = (int) ($revenueByMonth[$month->format('Y-m')] ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    /**
     * Doanh thu theo danh mục GỐC (Áo, Váy/Đầm...), cho biểu đồ tròn. Sản phẩm thuộc danh mục con được cộng
     * vào danh mục cha nhờ LEFT JOIN bảng categories lần thứ 2 (bí danh parents) rồi lấy COALESCE.
     * Tính trên tiền từng dòng hàng (giá × số lượng), chưa trừ mã giảm giá của cả đơn.
     *
     * SQL thuần:
     *   SELECT COALESCE(parents.name, categories.name) AS category_name,
     *          SUM(order_items.price * order_items.quantity) AS revenue
     *   FROM order_items
     *   JOIN orders ON orders.id = order_items.order_id
     *   JOIN product_variants ON product_variants.id = order_items.product_variant_id
     *   JOIN products ON products.id = product_variants.product_id
     *   JOIN categories ON categories.id = products.category_id
     *   LEFT JOIN categories AS parents ON parents.id = categories.parent_id
     *   WHERE orders.status = 'completed'
     *   GROUP BY COALESCE(parents.name, categories.name)
     *   ORDER BY revenue DESC
     *
     * @return array{labels: list<string>, values: list<int>}
     */
    public function revenueByCategory(): array
    {
        $rows = DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->join('categories', 'categories.id', '=', 'products.category_id')
            ->leftJoin('categories as parents', 'parents.id', '=', 'categories.parent_id')
            ->selectRaw('COALESCE(parents.name, categories.name) AS category_name')
            ->selectRaw('SUM(order_items.price * order_items.quantity) AS revenue')
            ->where('orders.status', OrderStatus::Completed->value)
            ->groupByRaw('COALESCE(parents.name, categories.name)')
            ->orderByDesc('revenue')
            ->get();

        return [
            'labels' => $rows->pluck('category_name')->all(),
            'values' => $rows->pluck('revenue')->map(fn ($revenue): int => (int) $revenue)->all(),
        ];
    }

    /**
     * Sản phẩm bán chạy nhất theo tổng số lượng trong các đơn hoàn thành.
     *
     * SQL thuần:
     *   SELECT products.id, products.name, products.slug, products.thumbnail,
     *          SUM(order_items.quantity) AS sold_quantity,
     *          SUM(order_items.price * order_items.quantity) AS revenue
     *   FROM order_items
     *   JOIN orders ON orders.id = order_items.order_id
     *   JOIN product_variants ON product_variants.id = order_items.product_variant_id
     *   JOIN products ON products.id = product_variants.product_id
     *   WHERE orders.status = 'completed'
     *   GROUP BY products.id, products.name, products.slug, products.thumbnail
     *   ORDER BY sold_quantity DESC
     *   LIMIT 5
     *
     * @return Collection<int, object{id: int, name: string, slug: string, thumbnail: string|null, sold_quantity: int|string, revenue: int|string}>
     */
    public function topProducts(int $limit = 5): Collection
    {
        return DB::table('order_items')
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->select('products.id', 'products.name', 'products.slug', 'products.thumbnail')
            ->selectRaw('SUM(order_items.quantity) AS sold_quantity')
            ->selectRaw('SUM(order_items.price * order_items.quantity) AS revenue')
            ->where('orders.status', OrderStatus::Completed->value)
            ->groupBy('products.id', 'products.name', 'products.slug', 'products.thumbnail')
            ->orderByDesc('sold_quantity')
            ->orderBy('products.id')
            ->limit($limit)
            ->get();
    }

    /**
     * Khách chi tiêu nhiều nhất (tổng tiền các đơn hoàn thành).
     *
     * SQL thuần:
     *   SELECT users.id, users.name, users.email, COUNT(orders.id) AS orders_count, SUM(orders.total) AS total_spent
     *   FROM orders
     *   JOIN users ON users.id = orders.user_id
     *   WHERE orders.status = 'completed'
     *   GROUP BY users.id, users.name, users.email
     *   ORDER BY total_spent DESC
     *   LIMIT 5
     *
     * @return Collection<int, object{id: int, name: string, email: string, orders_count: int|string, total_spent: int|string}>
     */
    public function topCustomers(int $limit = 5): Collection
    {
        return DB::table('orders')
            ->join('users', 'users.id', '=', 'orders.user_id')
            ->select('users.id', 'users.name', 'users.email')
            ->selectRaw('COUNT(orders.id) AS orders_count')
            ->selectRaw('SUM(orders.total) AS total_spent')
            ->where('orders.status', OrderStatus::Completed->value)
            ->groupBy('users.id', 'users.name', 'users.email')
            ->orderByDesc('total_spent')
            ->orderBy('users.id')
            ->limit($limit)
            ->get();
    }

    /**
     * @return EloquentCollection<int, Order>
     */
    public function latestOrders(int $limit = 5): EloquentCollection
    {
        return Order::query()->with('user')->latest()->latest('id')->take($limit)->get();
    }

    /**
     * SELECT SUM(total) FROM orders WHERE status = 'completed' AND created_at BETWEEN ? AND ?
     */
    private function completedRevenueBetween(CarbonInterface $from, CarbonInterface $to): int
    {
        return (int) DB::table('orders')
            ->where('status', OrderStatus::Completed->value)
            ->whereBetween('created_at', [$from, $to])
            ->sum('total');
    }

    /**
     * Biểu thức SQL đổi ngày giờ thành "2026-10". MySQL/MariaDB dùng DATE_FORMAT; SQLite (CSDL của PHPUnit)
     * không có hàm này nên dùng strftime. Cả hai cho cùng một kết quả.
     */
    private function monthExpression(string $column): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m', {$column})"
            : "DATE_FORMAT({$column}, '%Y-%m')";
    }
}
