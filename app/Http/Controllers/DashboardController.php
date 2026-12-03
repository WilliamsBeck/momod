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

        // Grafik penjualan 30 hari. Untuk admin, kolom omzet dibuang dulu
        // supaya angka Rupiah tidak ikut terkirim ke halaman (termasuk di kode sumber halaman).
        $salesChart = $service->salesLast30Days();
        if (! $isMaster) {
            $salesChart = array_map(fn ($day) => [
                'date' => $day['date'],
                'label' => $day['label'],
                'count' => $day['count'],
            ], $salesChart);
        }

        // Statistik umum: boleh dilihat master maupun admin.
        $data = [
            'totalItems' => $service->totalItems(),
            'lowStockCount' => $service->lowStockCount(),
            'todaySalesCount' => $service->todaySalesCount(),
            'salesChart' => $salesChart,
            'topItems' => $service->topSellingItems(5),
            'lowItems' => $service->lowStockItems(5),
        ];

        // Statistik keuangan: khusus master (pemilik toko).
        if ($isMaster) {
            $data['todayRevenue'] = $service->todayRevenue();
            $data['stockValue'] = $service->stockValue();
            $data['monthLoss'] = $service->monthLoss();
            $data['monthGrossProfit'] = $service->monthGrossProfit();
        }

        return view('dashboard.index', $data);
    }
}
