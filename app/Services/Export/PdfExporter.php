<?php

namespace App\Services\Export;

use App\Contracts\ExporterInterface;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

// Membuat file PDF laporan dari template umum resources/views/reports/pdf.blade.php.
// Contoh di controller laporan:
//   $exporter = new PdfExporter('1 - 30 November 2026', ['Total penjualan' => 'Rp 12.500.000']);
//   return $exporter->download('Laporan Penjualan', ['Kode', 'Tanggal', 'Total'], $rows);
// $rows berisi baris yang sudah siap tampil, misalnya [['PJ-20261130-001', '30/11/2026', 'Rp 68.000'], ...]
class PdfExporter implements ExporterInterface
{
    private ?string $period;
    private array $summary;

    // Periode dan ringkasan tidak ada di ExporterInterface, jadi dikirim lewat constructor
    public function __construct(?string $period = null, array $summary = [])
    {
        $this->period  = $period;
        $this->summary = $summary;   // ['Label' => 'Nilai', ...], boleh kosong
    }

    public function download(string $title, array $headings, array $rows)
    {
        $pdf = Pdf::loadView('reports.pdf', [
            'title'     => $title,
            'period'    => $this->period,
            'headings'  => $headings,
            'rows'      => $rows,
            'summary'   => $this->summary,
            'printedAt' => now(),
        ])->setPaper('a4', 'portrait');

        $this->addPageNumbers($pdf);

        return $pdf->download($this->fileName($title));
    }

    // "Halaman 1 dari 3" di kanan bawah setiap halaman.
    // Jumlah total halaman baru diketahui setelah PDF dirender, jadi ditulis lewat canvas dompdf
    // ({PAGE_NUM} dan {PAGE_COUNT} diganti otomatis oleh dompdf), bukan lewat CSS.
    private function addPageNumbers($pdf): void
    {
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('Helvetica');
        $grey = [0.42, 0.45, 0.52];

        // A4 = 595 x 842 point. Posisi kira-kira sejajar dengan tulisan "Dicetak ..." di footer.
        $canvas->page_text(483, 801, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 7, $grey);
    }

    // "Laporan Penjualan" -> laporan-penjualan-20261201-1430.pdf
    private function fileName(string $title): string
    {
        return Str::slug($title) . '-' . now()->format('Ymd-Hi') . '.pdf';
    }
}
