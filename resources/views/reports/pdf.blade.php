<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    {{-- Template umum PDF laporan (dipakai PdfExporter). CSS sederhana karena dompdf tidak memuat Bootstrap. --}}
    <style>
        @page { margin: 28mm 15mm 18mm 15mm; }

        /* Helvetica = font bawaan PDF, tidak perlu ditanam ke file, jadi ukuran PDF kecil */
        body { font-family: Helvetica, Arial, sans-serif; font-size: 10px; color: #1d2433; }

        /* Kop dan nomor halaman diulang di setiap halaman (position: fixed) */
        header { position: fixed; top: -20mm; left: 0; right: 0; height: 16mm; border-bottom: 1.5px solid #1d2433; }
        header .store { font-size: 15px; font-weight: bold; }
        header .sub { font-size: 9px; color: #6b7385; }
        footer { position: fixed; bottom: -11mm; left: 0; right: 0; height: 8mm; font-size: 8.5px; color: #6b7385; }

        h1 { font-size: 14px; margin: 0 0 4px; }
        .meta { color: #6b7385; margin-bottom: 10px; }
        .meta td { padding: 1px 12px 1px 0; }

        table.data { width: 100%; border-collapse: collapse; }
        table.data th { background: #eef2fc; text-align: left; font-weight: bold; padding: 5px 6px; border-bottom: 1px solid #b9c3dd; }
        table.data td { padding: 4px 6px; border-bottom: 0.5px solid #e7e9ee; vertical-align: top; }
        table.data tr:nth-child(even) td { background: #fafbfc; }
        .right, table.data th.right { text-align: right; }
        .empty { text-align: center; color: #6b7385; padding: 14px; }

        table.summary { margin-top: 10px; margin-left: auto; border-collapse: collapse; }
        table.summary td { padding: 3px 6px; }
        table.summary td.value { text-align: right; font-weight: bold; border-top: 0.5px solid #e7e9ee; }
    </style>
</head>
<body>
    <header>
        {{-- Kop: identitas toko dari Pengaturan > Identitas Toko. Alamat dan telepon yang kosong dilewati. --}}
        @php
            $store = \App\Models\StoreSetting::current();
            $contact = array_filter([$store->address, $store->phone ? 'Telp. ' . $store->phone : null]);
        @endphp
        <div class="store">{{ $store->name }}</div>
        @if ($contact)
            <div class="sub">{{ implode(' · ', $contact) }}</div>
        @endif
    </header>

    {{-- "Halaman x dari y" di kanan bawah ditulis oleh PdfExporter setelah PDF dirender --}}
    <footer>Dicetak {{ $printedAt->format('d/m/Y H:i') }}</footer>

    <h1>{{ $title }}</h1>
    <table class="meta">
        @if ($period)
            <tr><td>Periode</td><td>: {{ $period }}</td></tr>
        @endif
        <tr><td>Tanggal cetak</td><td>: {{ $printedAt->format('d/m/Y H:i') }}</td></tr>
    </table>

    @php
        // Kolom yang isinya angka atau rupiah dirata kanan supaya mudah dibandingkan
        $isNumber = fn ($value) => is_numeric(str_replace(['.', ',', '-', '+', ' '], '', (string) $value))
            || str_starts_with((string) $value, 'Rp');

        // Judul kolom ikut rata kanan kalau kolom itu berisi angka (cukup satu sel angka di kolom itu)
        $numberColumns = [];
        foreach ($rows as $row) {
            foreach (array_values($row) as $index => $cell) {
                if ($cell !== '' && $cell !== '-' && $isNumber($cell)) {
                    $numberColumns[$index] = true;
                }
            }
        }
    @endphp

    <table class="data">
        <thead>
            <tr>
                @foreach ($headings as $index => $heading)
                    <th class="{{ isset($numberColumns[$index]) ? 'right' : '' }}">{{ $heading }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $row)
                <tr>
                    @foreach ($row as $cell)
                        <td class="{{ $isNumber($cell) ? 'right' : '' }}">{{ $cell }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($headings) }}" class="empty">Tidak ada data pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    {{-- Ringkasan opsional, misalnya total penjualan atau total kerugian --}}
    @if (! empty($summary))
        <table class="summary">
            @foreach ($summary as $label => $value)
                <tr>
                    <td>{{ $label }}</td>
                    <td class="value">{{ $value }}</td>
                </tr>
            @endforeach
        </table>
    @endif
</body>
</html>
