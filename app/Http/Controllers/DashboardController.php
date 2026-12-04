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
            'todaySalesCount' => $service->todaySalesCount(),
            'topItems' => $service->topSellingItems(5),
            'lowItems' => $service->lowStockItems(5),
        ];

        // Statistik keuangan: khusus master (pemilik toko).
        if ($isMaster) {
            $data['todayRevenue'] = $service->todayRevenue();
            $data['stockValue'] = $service->stockValue();
            $data['monthLoss'] = $service->monthLoss();
            $data['monthGrossProfit'] = $service->monthGrossProfit();
            // Grafik omzet dan laba kotor 30 hari: angka keuangan, jadi admin tidak dikirimi datanya
            $data['salesChart'] = $service->salesLast30Days();
        }

        return view('dashboard.index', $data);
    }
}
