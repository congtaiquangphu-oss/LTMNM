<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\View\View;

/**
 * Trang Tổng quan của quản trị. · [TV4]
 * Mọi số liệu do DashboardService tính, controller chỉ gom lại đưa cho view.
 */
class DashboardController extends Controller
{
    public function index(DashboardService $dashboard): View
    {
        return view('admin.dashboard', [
            'cards' => $dashboard->summaryCards(),
            'revenueByMonth' => $dashboard->revenueByMonth(6),
            'revenueByCategory' => $dashboard->revenueByCategory(),
            'topProducts' => $dashboard->topProducts(5),
            'topCustomers' => $dashboard->topCustomers(5),
            'latestOrders' => $dashboard->latestOrders(5),
        ]);
    }
}
