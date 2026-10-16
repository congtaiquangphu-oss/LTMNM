{{--
    Trang Tổng quan của quản trị /admin · [TV4]
    Số liệu do DashboardService tính (chỉ đơn hoàn thành mới tính doanh thu). Biểu đồ vẽ bằng Chart.js (chỉ nạp ở trang này),
    dữ liệu biểu đồ in ra một thẻ JSON để admin.js đọc. Số trên thẻ đếm tăng dần khi tải trang (data-count-up).
--}}
@extends('layouts.admin')

@section('title', 'Tổng quan')
@section('page_title', 'Tổng quan')

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.5.1/dist/chart.umd.min.js" integrity="sha384-jb8JQMbMoBUzgWatfe6COACi2ljcDdZQ2OxczGA3bGNeWe+6DChMTBJemed7ZnvJ" crossorigin="anonymous" defer></script>
@endpush

@section('content')
    @php
        $change = $cards['revenue_change'];
        $chartData = ['revenueByMonth' => $revenueByMonth, 'revenueByCategory' => $revenueByCategory];
    @endphp

    <div class="stat-grid">
        <article class="stat-card">
            <span class="stat-card__label">Doanh thu tháng này</span>
            <span class="stat-card__value" data-count-up="{{ $cards['revenue_this_month'] }}" data-format="currency">{{ format_vnd($cards['revenue_this_month']) }}</span>
            @if ($change === null)
                <span class="stat-card__note">Cùng kỳ tháng trước chưa có doanh thu</span>
            @else
                <span class="stat-card__note {{ $change >= 0 ? 'stat-card__trend--up' : 'stat-card__trend--down' }}">
                    <i class="bi {{ $change >= 0 ? 'bi-arrow-up-right' : 'bi-arrow-down-right' }}" aria-hidden="true"></i>
                    {{ $change >= 0 ? '+' : '' }}{{ number_format($change, 1, ',', '.') }}% so với cùng kỳ tháng trước
                </span>
            @endif
        </article>

        <a href="{{ route('admin.orders.index', ['status' => 'pending']) }}" class="stat-card stat-card--link">
            <span class="stat-card__label">Đơn chờ xác nhận</span>
            <span class="stat-card__value" data-count-up="{{ $cards['pending_orders'] }}">{{ $cards['pending_orders'] }}</span>
            <span class="stat-card__note">Xử lý ngay <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
        </a>

        <a href="{{ route('admin.users.index') }}" class="stat-card stat-card--link">
            <span class="stat-card__label">Khách hàng</span>
            <span class="stat-card__value" data-count-up="{{ $cards['customers'] }}">{{ $cards['customers'] }}</span>
            <span class="stat-card__note">Tài khoản khách đã đăng ký</span>
        </a>

        <a href="{{ route('admin.products.index', ['stock' => 'low']) }}" class="stat-card stat-card--link">
            <span class="stat-card__label">Biến thể sắp hết hàng</span>
            <span class="stat-card__value {{ $cards['low_stock_variants'] > 0 ? 'stat-card__value--alert' : '' }}" data-count-up="{{ $cards['low_stock_variants'] }}">{{ $cards['low_stock_variants'] }}</span>
            <span class="stat-card__note">Tồn kho dưới {{ \App\Models\ProductVariant::LOW_STOCK_THRESHOLD }} chiếc</span>
        </a>
    </div>

    <div class="dashboard-charts">
        <section class="admin-card chart-card" aria-labelledby="revenueChartTitle">
            <div class="admin-card__head">
                <h2 class="admin-card__title" id="revenueChartTitle">Doanh thu 6 tháng gần nhất</h2>
                <span class="admin-card__hint">Chỉ tính đơn hoàn thành</span>
            </div>
            <div class="chart-card__canvas">
                <canvas id="revenueChart" role="img" aria-label="Biểu đồ đường doanh thu 6 tháng gần nhất"></canvas>
            </div>
            {{-- Bảng ẩn cho trình đọc màn hình: biểu đồ canvas không đọc được số liệu --}}
            <table class="visually-hidden">
                <caption>Doanh thu theo tháng</caption>
                @foreach ($revenueByMonth['labels'] as $index => $label)
                    <tr><th scope="row">{{ $label }}</th><td>{{ format_vnd($revenueByMonth['values'][$index]) }}</td></tr>
                @endforeach
            </table>
        </section>

        <section class="admin-card chart-card" aria-labelledby="categoryChartTitle">
            <div class="admin-card__head">
                <h2 class="admin-card__title" id="categoryChartTitle">Doanh thu theo danh mục</h2>
            </div>
            @if ($revenueByCategory['values'] === [])
                <p class="admin-muted">Chưa có đơn hoàn thành nào.</p>
            @else
                <div class="chart-card__canvas chart-card__canvas--round">
                    <canvas id="categoryChart" role="img" aria-label="Biểu đồ tròn doanh thu theo danh mục"></canvas>
                </div>
                <table class="visually-hidden">
                    <caption>Doanh thu theo danh mục</caption>
                    @foreach ($revenueByCategory['labels'] as $index => $label)
                        <tr><th scope="row">{{ $label }}</th><td>{{ format_vnd($revenueByCategory['values'][$index]) }}</td></tr>
                    @endforeach
                </table>
            @endif
        </section>
    </div>

    <script type="application/json" id="dashboardCharts">@json($chartData)</script>

    <div class="dashboard-tables">
        <section class="admin-card" aria-labelledby="topProductsTitle">
            <div class="admin-card__head">
                <h2 class="admin-card__title" id="topProductsTitle">Top 5 sản phẩm bán chạy</h2>
            </div>
            @if ($topProducts->isEmpty())
                <p class="admin-muted">Chưa có đơn hoàn thành nào.</p>
            @else
                <ol class="rank-list">
                    @foreach ($topProducts as $product)
                        <li class="rank-list__item">
                            <span class="rank-list__index">{{ $loop->iteration }}</span>
                            <img src="{{ image_url($product->thumbnail) }}" alt="" class="admin-thumb" width="40" height="53" loading="lazy">
                            <span class="rank-list__main">
                                <a href="{{ route('admin.products.edit', $product->id) }}">{{ $product->name }}</a>
                                <small>Đã bán {{ $product->sold_quantity }} chiếc</small>
                            </span>
                            <strong class="rank-list__value">{{ format_vnd($product->revenue) }}</strong>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="admin-card" aria-labelledby="topCustomersTitle">
            <div class="admin-card__head">
                <h2 class="admin-card__title" id="topCustomersTitle">Top 5 khách chi tiêu nhiều nhất</h2>
            </div>
            @if ($topCustomers->isEmpty())
                <p class="admin-muted">Chưa có đơn hoàn thành nào.</p>
            @else
                <ol class="rank-list">
                    @foreach ($topCustomers as $customer)
                        <li class="rank-list__item">
                            <span class="rank-list__index">{{ $loop->iteration }}</span>
                            <span class="rank-list__main">
                                <a href="{{ route('admin.users.show', $customer->id) }}">{{ $customer->name }}</a>
                                <small>{{ $customer->orders_count }} đơn · {{ $customer->email }}</small>
                            </span>
                            <strong class="rank-list__value">{{ format_vnd($customer->total_spent) }}</strong>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>

        <section class="admin-card dashboard-tables__wide" aria-labelledby="latestOrdersTitle">
            <div class="admin-card__head">
                <h2 class="admin-card__title" id="latestOrdersTitle">5 đơn mới nhất</h2>
                <a href="{{ route('admin.orders.index') }}" class="link-underline">Xem tất cả</a>
            </div>
            <div class="table-responsive">
                <table class="table admin-table">
                    <thead>
                        <tr>
                            <th scope="col">Mã đơn</th>
                            <th scope="col">Khách hàng</th>
                            <th scope="col">Thời gian</th>
                            <th scope="col" class="text-end">Tổng tiền</th>
                            <th scope="col">Trạng thái</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($latestOrders as $order)
                            <tr>
                                <td><a href="{{ route('admin.orders.show', $order) }}" class="admin-code">{{ $order->code }}</a></td>
                                <td>{{ $order->receiver_name }}<br><small class="admin-muted">{{ $order->user->email }}</small></td>
                                <td>{{ $order->created_at->format('H:i d/m/Y') }}</td>
                                <td class="text-end">{{ format_vnd($order->total) }}</td>
                                <td><x-status-badge :status="$order->status" /></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="admin-muted">Chưa có đơn hàng nào.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection
