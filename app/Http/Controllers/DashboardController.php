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

        // Statistik umum: boleh dilihat master maupun admin.
        $data = [
            'totalItems' => $service->totalItems(),
            'lowStockCount' => $service->lowStockCount(),
            'todaySalesCount' => $service->todaySalesCount(),
            'movements' => $service->movementsLast7Days(),
            'topItems' => $service->topSellingItems(5),
            'lowItems' => $service->lowStockItems(5),
        ];

        // Statistik keuangan: khusus master (pemilik toko).
        if (auth()->user()->isMaster()) {
            $data['todayRevenue'] = $service->todayRevenue();
            $data['stockValue'] = $service->stockValue();
            $data['monthLoss'] = $service->monthLoss();
            $data['monthGrossProfit'] = $service->monthGrossProfit();
        }

        return view('dashboard.index', $data);
    }
}
