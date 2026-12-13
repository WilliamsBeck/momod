<?php

namespace App\Notifications;

use App\Models\Item;
use Illuminate\Notifications\Notification;

// Notifikasi stok menipis/habis, disimpan di tabel notifications
// Sengaja tanpa queue: langsung tersimpan, dan ikut batal
// kalau DB::transaction di kelas transaksi gagal
class LowStockNotification extends Notification
{
    // $level: 'menipis' atau 'habis'
    public function __construct(private Item $item, private string $level)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // Kolom data (JSON), angkanya disimpan saat notifikasi dibuat
    public function toArray(object $notifiable): array
    {
        $stock = (float) $this->item->stock;
        $minStock = (float) $this->item->min_stock;

        $message = $this->level === 'habis'
            ? "Stok {$this->item->name} habis"
            : "Stok {$this->item->name} menipis: sisa " . $this->number($stock) . " {$this->item->unit} (minimum " . $this->number($minStock) . ')';

        return [
            'item_id' => $this->item->id,
            'item_code' => $this->item->code,
            'item_name' => $this->item->name,
            'unit' => $this->item->unit,
            'stock' => $stock,
            'min_stock' => $minStock,
            'level' => $this->level,
            'message' => $message,
        ];
    }

    // 3 -> "3", 2.5 -> "2,5", 1250 -> "1.250"
    private function number(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, ',', '.'), '0'), ',');
    }
}
