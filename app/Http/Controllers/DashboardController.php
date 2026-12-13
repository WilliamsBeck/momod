<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;

// Dashboard: ringkasan stok dan penjualan
// Angka keuangan cuma dikirim kalau yang login master
class DashboardController extends Controller
{
    public function index()
    {
        $service = new DashboardService();
        $isMaster = auth()->user()->isMaster();

        // Untuk master dan admin
        $data = [
            'totalItems' => $service->totalItems(),
            'lowStockCount' => $service->lowStockCount(),
            'outOfStockCount' => $service->outOfStockCount(),
            'todaySalesCount' => $service->todaySalesCount(),
            // % dibanding kemarin, null kalau kemarin kosong
            'salesCountChange' => DashboardService::percentChange($service->todaySalesCount(), $service->yesterdaySalesCount()),
            'topItems' => $service->topSellingItems(5),
            'lowItems' => $service->lowStockItems(5),
        ];

        // Khusus master
        if ($isMaster) {
            $data['todayRevenue'] = $service->todayRevenue();
            $data['revenueChange'] = DashboardService::percentChange($data['todayRevenue'], $service->yesterdayRevenue());
            $data['stockValue'] = $service->stockValue();
            $data['monthLoss'] = $service->monthLoss();
            $data['lossChange'] = DashboardService::percentChange($data['monthLoss'], $service->lastMonthLoss());
            $data['monthGrossProfit'] = $service->monthGrossProfit();
            $data['profitChange'] = DashboardService::percentChange($data['monthGrossProfit'], $service->lastMonthGrossProfit());
            // Grafik 30 hari juga angka keuangan, admin tidak dikirimi
            $data['salesChart'] = $service->salesLast30Days();
        }

        return view('dashboard.index', $data);
    }
}
