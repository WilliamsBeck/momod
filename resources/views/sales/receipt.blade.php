<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Struk {{ $sale->code }}</title>
    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            background: #e9ecef;
            font-family: 'Courier New', Courier, monospace;
            font-size: 12px;
            color: #000;
        }

        .receipt {
            width: 80mm;
            margin: 12px auto;
            padding: 6mm 4mm;
            background: #fff;
        }

        .center { text-align: center; }
        .bold   { font-weight: bold; }
        .store  { font-size: 15px; font-weight: bold; }
        .line   { border-top: 1px dashed #000; margin: 6px 0; }
        .row    { display: flex; justify-content: space-between; gap: 8px; }
        .item   { margin-bottom: 4px; }
        .muted  { color: #333; }

        .actions {
            width: 80mm;
            margin: 12px auto;
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        .actions button,
        .actions a {
            padding: 6px 14px;
            border: 1px solid #333;
            background: #fff;
            color: #000;
            font-family: inherit;
            font-size: 12px;
            text-decoration: none;
            cursor: pointer;
        }

        .actions button { background: #212529; color: #fff; }

        @page { size: 80mm auto; margin: 0; }

        @media print {
            body { background: #fff; }
            .receipt { width: 80mm; margin: 0; padding: 4mm; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <div class="actions no-print">
        <button type="button" onclick="window.print()">Cetak</button>
        <a href="{{ route('sales.show', $sale) }}">Kembali</a>
    </div>

    <div class="receipt">
        <div class="center">
            {{-- Identitas toko dari Pengaturan > Identitas Toko. Alamat dan telepon yang kosong tidak ditampilkan. --}}
            @php($store = \App\Models\StoreSetting::current())
            <div class="store">{{ $store->name }}</div>
            @if ($store->address)
                <div>{{ $store->address }}</div>
            @endif
            @if ($store->phone)
                <div>Telp. {{ $store->phone }}</div>
            @endif
        </div>

        <div class="line"></div>

        <div>Kode  : {{ $sale->code }}</div>
        <div>Tanggal: {{ \Carbon\Carbon::parse($sale->sale_date)->format('d/m/Y H:i') }}</div>
        <div>Kasir : {{ $sale->user->name }}</div>

        <div class="line"></div>

        @foreach ($sale->items as $line)
            <div class="item">
                <div>{{ $line->item->name }}</div>
                <div class="row muted">
                    <span>{{ rtrim(rtrim(number_format($line->quantity, 2, ',', '.'), '0'), ',') }} {{ $line->item->unit }} x {{ number_format($line->price, 0, ',', '.') }}</span>
                    <span>{{ number_format($line->subtotal, 0, ',', '.') }}</span>
                </div>
            </div>
        @endforeach

        <div class="line"></div>

        <div class="row">
            <span>Subtotal</span>
            <span>{{ number_format($sale->subtotal, 0, ',', '.') }}</span>
        </div>

        @if ($sale->discount > 0)
            <div class="row">
                <span>Diskon</span>
                <span>-{{ number_format($sale->discount, 0, ',', '.') }}</span>
            </div>
        @endif

        <div class="row bold">
            <span>TOTAL</span>
            <span>{{ number_format($sale->grand_total, 0, ',', '.') }}</span>
        </div>

        <div class="line"></div>

        <div class="row">
            <span>Bayar ({{ $methods[$sale->payment_method] ?? $sale->payment_method }})</span>
            <span>{{ number_format($sale->paid_amount, 0, ',', '.') }}</span>
        </div>

        @if ($sale->payment_method === 'cash')
            <div class="row">
                <span>Kembalian</span>
                <span>{{ number_format($sale->change_amount, 0, ',', '.') }}</span>
            </div>
        @elseif ($sale->payment_reference)
            {{-- Referensi QRIS/kartu tidak wajib, jadi hanya dicetak kalau ada isinya --}}
            <div class="row">
                <span>No. ref</span>
                <span>{{ $sale->payment_reference }}</span>
            </div>
        @endif

        <div class="line"></div>

        @if ($store->receipt_footer)
            <div class="center">{{ $store->receipt_footer }}</div>
        @endif
    </div>

    {{-- Kalau dibuka dengan ?autoprint=1 (dari halaman POS setelah transaksi), langsung cetak --}}
    <script>
        if (new URLSearchParams(window.location.search).has('autoprint')) {
            window.addEventListener('load', function () {
                window.print();
            });
        }
    </script>
</body>
</html>
