<?php

namespace App\Support;

use App\Models\StockOpname;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

// BR-19: kunci periode setelah stock opname.
// Stok yang sudah dihitung fisik dan difinalisasi dianggap benar, jadi transaksi bertanggal
// sebelum atau sama dengan finalisasi opname terakhir tidak boleh dibuat, dihapus, atau di-refund.
// Koreksinya lewat penyesuaian stok bertanggal hari ini.
//
// Contoh:
//   PeriodLock::lockedUntil();                                    // 26/11/2026 19:30, atau null
//   PeriodLock::isLocked($purchase->purchase_date);               // true kalau tanggalnya <= kunci
//   PeriodLock::ensureOpen($purchase->purchase_date, 'Pembelian'); // melempar InvalidArgumentException kalau terkunci
class PeriodLock
{
    // Waktu finalisasi stock opname final yang paling baru, atau null kalau belum ada
    public static function lockedUntil(): ?Carbon
    {
        $finalizedAt = StockOpname::where('status', 'final')->max('finalized_at');

        return $finalizedAt ? Carbon::parse($finalizedAt) : null;
    }

    public static function isLocked(Carbon $date): bool
    {
        $lockedUntil = self::lockedUntil();

        return $lockedUntil !== null && $date->lessThanOrEqualTo($lockedUntil);
    }

    // Dipanggil controller sebelum menghapus atau me-refund. Pesannya ditampilkan ke pengguna.
    public static function ensureOpen(Carbon $date, string $label): void
    {
        if (self::isLocked($date)) {
            throw new InvalidArgumentException(
                "{$label} tanggal {$date->format('d/m/Y')} sudah terkunci oleh stock opname "
                . self::lockedUntil()->format('d/m/Y') . '. Buat penyesuaian stok untuk koreksi.'
            );
        }
    }
}
