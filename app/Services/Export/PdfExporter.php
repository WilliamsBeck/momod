<?php

namespace App\Services\Export;

use App\Contracts\ExporterInterface;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;

// PDF laporan, template-nya reports/pdf.blade.php.
// Contoh:
// $exporter = new PdfExporter('1 - 30 November 2026', ['Total penjualan' => 'Rp 12.500.000']);
// return $exporter->download('Laporan Penjualan', ['Kode', 'Tanggal', 'Total'], $rows);
// $rows sudah dalam bentuk teks siap tampil
class PdfExporter implements ExporterInterface
{
    private ?string $period;
    private array $summary;

    // periode & ringkasan tidak ada di interface, jadi lewat constructor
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

    // "Halaman 1 dari 3" di kanan bawah
    // Total halaman baru ketahuan setelah render, jadi ditulis lewat canvas dompdf
    // ({PAGE_NUM} / {PAGE_COUNT} diisi dompdf)
    private function addPageNumbers($pdf): void
    {
        $dompdf = $pdf->getDomPDF();
        $dompdf->render();

        $canvas = $dompdf->getCanvas();
        $font = $dompdf->getFontMetrics()->getFont('Helvetica');
        $grey = [0.42, 0.45, 0.52];

        // A4 = 595 x 842 pt, sejajar tulisan "Dicetak ..." di footer
        $canvas->page_text(483, 801, 'Halaman {PAGE_NUM} dari {PAGE_COUNT}', $font, 7, $grey);
    }

    // "Laporan Penjualan" -> laporan-penjualan-20261201-1430.pdf
    private function fileName(string $title): string
    {
        return Str::slug($title) . '-' . now()->format('Ymd-Hi') . '.pdf';
    }
}
