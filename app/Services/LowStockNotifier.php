<?php

namespace App\Services;

use App\Models\Item;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;

// Mengirim notifikasi stok menipis atau habis ke semua user aktif.
// Dipanggil setiap stok berubah (AbstractStockTransaction::process, StockReversal::run)
// dan setiap stok minimum berubah (StockController, ItemController, ReorderPointCalculator).
// Batasnya tetap items.min_stock, kelas ini hanya membaca angka itu.
class LowStockNotifier
{
    public static function check(Item $item): void
    {
        $level = self::level($item);

        // Notifikasi stok menipis barang ini yang belum dibaca, milik semua user
        $unread = fn () => DatabaseNotification::query()
            ->where('type', LowStockNotification::class)
            ->whereNull('read_at')
            ->where('data->item_id', $item->id);

        // Stok aman, atau barang nonaktif (tidak dijual lagi): notifikasi lama tidak berlaku, tandai dibaca
        if ($level === null || ! $item->is_active) {
            $unread()->update(['read_at' => now()]);

            return;
        }

        // Level berubah (misalnya menipis menjadi habis): notifikasi level lama ditandai dibaca
        $unread()->where('data->level', '!=', $level)->update(['read_at' => now()]);

        // User yang sudah punya notifikasi belum dibaca untuk barang dan level yang sama tidak dikirimi lagi,
        // supaya notifikasi tidak muncul berulang di setiap transaksi.
        $alreadyNotified = $unread()
            ->where('data->level', $level)
            ->where('notifiable_type', User::class)
            ->pluck('notifiable_id');

        $users = User::where('is_active', true)
            ->whereNotIn('id', $alreadyNotified)
            ->get();

        Notification::send($users, new LowStockNotification($item, $level));
    }

    // 'habis', 'menipis', atau null kalau aman. Aturannya sama dengan Item::stockStatus().
    public static function level(Item $item): ?string
    {
        return match ($item->stockStatus()) {
            'Habis' => 'habis',
            'Menipis' => 'menipis',
            default => null,
        };
    }
}
