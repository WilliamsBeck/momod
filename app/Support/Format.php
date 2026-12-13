<?php

namespace App\Support;

use Illuminate\Support\Carbon;

// Format angka dan tanggal di satu tempat, supaya semua halaman tampil sama.
// Di view cukup ditulis Format::rupiah($x) (alias "Format" didaftarkan di config/app.php).
// PDF laporan dan struk punya format sendiri dan tidak memakai kelas ini.
class Format
{
    // 125000 -> "Rp 125.000"
    public static function rupiah($value): string
    {
        return 'Rp ' . number_format((float) $value, 0, ',', '.');
    }

    // Bilangan bulat untuk hitungan (jumlah nota, jumlah barang): 1234 -> "1.234"
    public static function angka($value): string
    {
        return number_format((float) $value, 0, ',', '.');
    }

    // Jumlah dan stok selalu 2 angka di belakang koma: 3 -> "3,00", dengan satuan -> "3,00 sak"
    public static function qty($value, ?string $unit = null): string
    {
        $text = number_format((float) $value, 2, ',', '.');

        return $unit ? $text . ' ' . $unit : $text;
    }

    // "2026-12-12 15:40:00" -> "12/12/2026". Kosong -> "-"
    public static function tanggal($date): string
    {
        return $date ? Carbon::parse($date)->format('d/m/Y') : '-';
    }

    // "2026-12-12 15:40:00" -> "12/12/2026 15:40". Kosong -> "-"
    public static function tanggalJam($date): string
    {
        return $date ? Carbon::parse($date)->format('d/m/Y H:i') : '-';
    }

    // Waktu relatif dalam bahasa Indonesia: "5 menit yang lalu", "2 jam yang lalu". Kosong -> "-"
    public static function waktuRelatif($date): string
    {
        return $date ? Carbon::parse($date)->locale('id')->diffForHumans() : '-';
    }

    // Tanggal panjang: "Sabtu, 12 Desember 2026"
    public static function tanggalPanjang($date): string
    {
        return $date ? Carbon::parse($date)->locale('id')->translatedFormat('l, j F Y') : '-';
    }

    // Perubahan persen untuk kartu angka: 12.5 -> "+12,5%", -5 -> "-5,0%"
    public static function persen(float $value): string
    {
        return ($value > 0 ? '+' : '') . number_format($value, 1, ',', '.') . '%';
    }
}
