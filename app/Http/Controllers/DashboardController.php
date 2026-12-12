<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;

// Halaman utama setelah login: ringkasan stok dan penjualan.
// Angka keuangan hanya dihitung dan dikirim untuk master.
class DashboardController extends Controller
{
    public function index()
    {
        $service = new DashboardService();
        $isMaster = auth()->user()->isMaster();

        // Statistik umum: boleh dilihat master maupun admin.
        $data = [
            'totalItems' => $service->totalItems(),
            'lowStockCount' => $service->lowStockCount(),
            'outOfStockCount' => $service->outOfStockCount(),
            'todaySalesCount' => $service->todaySalesCount(),
            // Persen dibanding kemarin. null kalau kemarin tidak ada nota.
            'salesCountChange' => DashboardService::percentChange($service->todaySalesCount(), $service->yesterdaySalesCount()),
            'topItems' => $service->topSellingItems(5),
            'lowItems' => $service->lowStockItems(5),
        ];

        // Statistik keuangan: khusus master (pemilik toko).
        if ($isMaster) {
            $data['todayRevenue'] = $service->todayRevenue();
            $data['revenueChange'] = DashboardService::percentChange($data['todayRevenue'], $service->yesterdayRevenue());
            $data['stockValue'] = $service->stockValue();
            $data['monthLoss'] = $service->monthLoss();
            $data['lossChange'] = DashboardService::percentChange($data['monthLoss'], $service->lastMonthLoss());
            $data['monthGrossProfit'] = $service->monthGrossProfit();
            $data['profitChange'] = DashboardService::percentChange($data['monthGrossProfit'], $service->lastMonthGrossProfit());
            // Grafik omzet dan laba kotor 30 hari: angka keuangan, jadi admin tidak dikirimi datanya
            $data['salesChart'] = $service->salesLast30Days();
        }

        return view('dashboard.index', $data);
    }
}
