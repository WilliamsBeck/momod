@extends('layouts.app')

@section('title', $opname->code)

@section('content')
    @php
        $isFinal = $opname->status === 'final';
        $values = $opname->valueSummary();   // nilai sistem, fisik, dan selisih (jumlah x HPP)
    @endphp

    <x-page-header :title="'Stock opname ' . $opname->code" :subtitle="$opname->category->name ?? 'Semua barang'">
        {{-- BR-19: opname final hanya bisa dihapus kalau itu yang terakhir dan belum ada mutasi sesudahnya --}}
        @if (! $opname->canBeDeleted())
            <x-locked-badge text="Terkunci, sudah ada transaksi setelah opname ini" />
        @elseif (auth()->user()->isMaster())
            <x-delete-button :action="route('opnames.destroy', $opname)" />
        @endif
        <a href="{{ route('opnames.index') }}" class="btn btn-outline-secondary">Kembali</a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-sm-6 col-lg-3">
                    <div class="text-muted small">Status</div>
                    @if ($isFinal)
                        <span class="badge text-bg-success">Final</span>
                    @else
                        <span class="badge text-bg-warning">Draft</span>
                    @endif
                </div>
                <div class="col-sm-6 col-lg-3">
                    <div class="text-muted small">Dibuat oleh</div>
                    <div>{{ $opname->user->name }}, {{ $opname->created_at->format('d/m/Y H:i') }}</div>
                </div>
                @if ($isFinal)
                    <div class="col-sm-6 col-lg-3">
                        <div class="text-muted small">Difinalisasi oleh</div>
                        <div>{{ $opname->finalizer->name }}, {{ $opname->finalized_at->format('d/m/Y H:i') }}</div>
                    </div>
                @endif
                @if ($opname->note)
                    <div class="col-12">
                        <div class="text-muted small">Catatan</div>
                        <div>{{ $opname->note }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Total nilai stok sistem</div>
                <div class="fs-5 fw-semibold">Rp {{ number_format($values['system'], 0, ',', '.') }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Total nilai fisik</div>
                <div class="fs-5 fw-semibold">Rp {{ number_format($values['physical'], 0, ',', '.') }}</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card h-100"><div class="card-body">
                <div class="text-muted small">Total nilai selisih</div>
                <div class="fs-5 fw-semibold {{ $values['difference'] < 0 ? 'text-danger' : ($values['difference'] > 0 ? 'text-success' : '') }}">
                    Rp {{ number_format($values['difference'], 0, ',', '.') }}
                </div>
            </div></div>
        </div>
    </div>
    <p class="text-muted small mb-3">
        @if ($isFinal)
            Nilai memakai HPP yang tersimpan saat finalisasi.
        @else
            Nilai memakai HPP barang saat ini dan jumlah fisik yang sudah disimpan. Barang yang jumlah fisiknya belum diisi tidak ikut dihitung di nilai fisik dan selisih.
        @endif
    </p>

    @if ($isFinal)
        {{-- Sudah final: hanya dibaca --}}
        @php $totalValue = $values['difference']; @endphp
        <div class="card">
            <div class="card-header">Hasil opname ({{ $opname->items->count() }} barang)</div>
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Barang</th>
                            <th class="text-end">Stok sistem</th>
                            <th class="text-end">Jumlah fisik</th>
                            <th class="text-end">Selisih</th>
                            <th class="text-end">HPP</th>
                            <th class="text-end">Nilai selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($opname->items as $row)
                            @php $value = $row->difference * $row->cost_price; @endphp
                            <tr class="{{ $row->difference == 0 ? 'text-muted' : '' }}">
                                <td class="text-nowrap">{{ $row->item->code }}</td>
                                <td>{{ $row->item->name }}</td>
                                <td class="text-end text-nowrap">{{ number_format($row->system_qty, 2, ',', '.') }} {{ $row->item->unit }}</td>
                                <td class="text-end text-nowrap">{{ number_format($row->physical_qty, 2, ',', '.') }}</td>
                                <td class="text-end text-nowrap {{ $row->difference < 0 ? 'text-danger' : ($row->difference > 0 ? 'text-success' : '') }}">
                                    {{ $row->difference > 0 ? '+' : '' }}{{ number_format($row->difference, 2, ',', '.') }}
                                </td>
                                <td class="text-end text-nowrap">Rp {{ number_format($row->cost_price, 0, ',', '.') }}</td>
                                <td class="text-end text-nowrap {{ $value < 0 ? 'text-danger' : ($value > 0 ? 'text-success' : '') }}">
                                    Rp {{ number_format($value, 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="6" class="text-end">Total nilai selisih</th>
                            <th class="text-end text-nowrap {{ $totalValue < 0 ? 'text-danger' : ($totalValue > 0 ? 'text-success' : '') }}">
                                Rp {{ number_format($totalValue, 0, ',', '.') }}
                            </th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @else
        {{-- Draft: isi jumlah fisik. Selisih dihitung otomatis di browser. --}}
        <form method="POST" action="{{ route('opnames.update', $opname) }}">
            @csrf
            @method('PUT')

            <div class="card">
                <div class="card-header">Isi jumlah fisik ({{ $opname->items->count() }} barang)</div>
                <div class="table-responsive">
                    <table class="table align-middle">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Barang</th>
                                <th class="text-end">Stok sistem</th>
                                <th class="line-qty">Jumlah fisik</th>
                                <th class="text-end">Selisih</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($opname->items as $row)
                                <tr>
                                    <td class="text-nowrap">{{ $row->item->code }}</td>
                                    <td>{{ $row->item->name }}</td>
                                    <td class="text-end text-nowrap">{{ number_format($row->system_qty, 2, ',', '.') }} {{ $row->item->unit }}</td>
                                    <td class="line-qty">
                                        {{-- Nama input memakai id baris opname: physical_qty[12] --}}
                                        <input type="number" name="physical_qty[{{ $row->id }}]" step="0.01" min="0"
                                               value="{{ old("physical_qty.{$row->id}", $row->physical_qty) }}"
                                               class="form-control form-control-sm @error("physical_qty.{$row->id}") is-invalid @enderror"
                                               data-physical data-system="{{ $row->system_qty }}">
                                        @error("physical_qty.{$row->id}")
                                            <div class="invalid-feedback">{{ $message }}</div>
                                        @enderror
                                    </td>
                                    <td class="text-end text-nowrap" data-difference>-</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="d-flex flex-wrap gap-2 mt-3">
                <button type="submit" class="btn btn-primary">Simpan jumlah fisik</button>
            </div>
        </form>

        {{-- Finalisasi hanya untuk master. Form terpisah supaya tidak ikut menyimpan jumlah fisik. --}}
        @if (auth()->user()->isMaster())
            <form method="POST" action="{{ route('opnames.finalize', $opname) }}" class="mt-3"
                  onsubmit="return confirm('Finalisasi opname ini? Stok barang akan disamakan dengan jumlah fisik dan tidak bisa dibatalkan. Pastikan jumlah fisik sudah disimpan.')">
                @csrf
                <button type="submit" class="btn btn-success">
                    <i class="bi bi-check2-circle me-1"></i>Finalisasi opname
                </button>
                <span class="text-muted small ms-2">Simpan jumlah fisik dulu sebelum finalisasi.</span>
            </form>
        @endif

        @push('scripts')
        <script>
            // Selisih = jumlah fisik - stok sistem, dihitung setiap kali isian berubah
            function showDifference(input) {
                const cell = input.closest('tr').querySelector('[data-difference]');
                if (input.value === '') {
                    cell.textContent = '-';
                    cell.className = 'text-end text-nowrap';
                    return;
                }
                const diff = parseFloat(input.value) - parseFloat(input.dataset.system);
                cell.textContent = (diff > 0 ? '+' : '') + diff.toLocaleString('id-ID', { maximumFractionDigits: 2 });
                cell.className = 'text-end text-nowrap ' + (diff < 0 ? 'text-danger' : (diff > 0 ? 'text-success' : ''));
            }

            document.querySelectorAll('[data-physical]').forEach(function (input) {
                showDifference(input);
                input.addEventListener('input', function () { showDifference(input); });
            });
        </script>
        @endpush
    @endif
@endsection
