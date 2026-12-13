<?php

namespace App\Services;

use App\Models\Item;
use App\Models\User;
use App\Notifications\LowStockNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;

// Kirim notifikasi stok menipis/habis ke semua user aktif
// Dipanggil tiap stok atau stok minimum berubah
// Batasnya tetap items.min_stock
class LowStockNotifier
{
    public static function check(Item $item): void
    {
        $level = self::level($item);

        // notif barang ini yang belum dibaca (semua user)
        $unread = fn () => DatabaseNotification::query()
            ->where('type', LowStockNotification::class)
            ->whereNull('read_at')
            ->where('data->item_id', $item->id);

        // Stok aman / barang nonaktif: notif lama ditandai dibaca
        if ($level === null || ! $item->is_active) {
            $unread()->update(['read_at' => now()]);

            return;
        }

        // Level berubah (menipis -> habis): yang lama ditandai dibaca
        $unread()->where('data->level', '!=', $level)->update(['read_at' => now()]);

        // Yang sudah punya notif belum dibaca untuk level yang sama tidak dikirimi lagi,
        // biar tidak dobel tiap transaksi
        $alreadyNotified = $unread()
            ->where('data->level', $level)
            ->where('notifiable_type', User::class)
            ->pluck('notifiable_id');

        $users = User::where('is_active', true)
            ->whereNotIn('id', $alreadyNotified)
            ->get();

        Notification::send($users, new LowStockNotification($item, $level));
    }

    // 'habis' / 'menipis' / null, sama dengan Item::stockStatus()
    public static function level(Item $item): ?string
    {
        return match ($item->stockStatus()) {
            'Habis' => 'habis',
            'Menipis' => 'menipis',
            default => null,
        };
    }
}
