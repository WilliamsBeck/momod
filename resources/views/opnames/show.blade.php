@extends('layouts.app')

@section('title', $opname->code)

@section('content')
    @php
        $isFinal = $opname->status === 'final';
        $values = $opname->valueSummary();   // nilai sistem, fisik, dan selisih (jumlah x HPP)
        // HPP dan nilai Rupiah hanya untuk master. Admin cukup melihat barang, jumlah, dan selisih.
        $isMaster = auth()->user()->isMaster();
    @endphp

    <x-page-header :title="$opname->code" :subtitle="'Stock opname, ' . ($opname->category->name ?? 'semua barang')"
                   :breadcrumb="['Stock Opname' => route('opnames.index'), $opname->code => null]">
        <a href="{{ route('opnames.index') }}" class="btn btn-outline-secondary">Kembali</a>
        {{-- BR-19: opname final hanya bisa dihapus kalau itu yang terakhir dan belum ada mutasi sesudahnya --}}
        @if (! $opname->canBeDeleted())
            <x-locked-badge text="Terkunci, sudah ada transaksi setelah opname ini" />
        @elseif ($isMaster)
            <x-delete-button :action="route('opnames.destroy', $opname)" :small="false" />
        @endif
    </x-page-header>

    <div class="card mb-3">
        <div class="card-header">Informasi opname</div>
        <div class="card-body">
            <div class="info-grid">
                <x-info-item label="Status"><x-status-badge :status="$opname->status" /></x-info-item>
                <x-info-item label="Cakupan">{{ $opname->category->name ?? 'Semua barang' }}</x-info-item>
                <x-info-item label="Dibuat oleh">{{ $opname->user->name }}, {{ Format::tanggalJam($opname->created_at) }}</x-info-item>
                @if ($isFinal)
                    <x-info-item label="Difinalisasi oleh">{{ $opname->finalizer->name }}, {{ Format::tanggalJam($opname->finalized_at) }}</x-info-item>
                @endif
                @if ($opname->note)
                    <x-info-item label="Catatan" wide>{{ $opname->note }}</x-info-item>
                @endif
            </div>
        </div>
    </div>

    @if ($isMaster)
        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <div class="info-label">Total nilai stok sistem</div>
                    <div class="fs-5 fw-semibold num">{{ Format::rupiah($values['system']) }}</div>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <div class="info-label">Total nilai fisik</div>
                    <div class="fs-5 fw-semibold num">{{ Format::rupiah($values['physical']) }}</div>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <div class="info-label">Total nilai selisih</div>
                    <div class="fs-5 fw-semibold num {{ $values['difference'] < 0 ? 'text-danger' : ($values['difference'] > 0 ? 'text-success' : '') }}">
                        {{ Format::rupiah($values['difference']) }}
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
    @endif

    @if ($isFinal)
        {{-- Sudah final: hanya dibaca --}}
        @php $totalValue = $values['difference']; @endphp
        <div class="card">
            <div class="card-header">Hasil opname ({{ $opname->items->count() }} barang)</div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Barang</th>
                            <th class="text-end">Stok sistem</th>
                            <th class="text-end">Jumlah fisik</th>
                            <th class="text-end">Selisih</th>
                            @if ($isMaster)
                                <th class="text-end">HPP</th>
                                <th class="text-end">Nilai selisih</th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($opname->items as $row)
                            @php $value = $row->difference * $row->cost_price; @endphp
                            <tr class="{{ $row->difference == 0 ? 'text-muted' : '' }}">
                                <td class="text-nowrap">{{ $row->item->code }}</td>
                                <td class="fw-semibold">{{ $row->item->name }}</td>
                                <td class="text-end">{{ Format::qty($row->system_qty, $row->item->unit) }}</td>
                                <td class="text-end">{{ Format::qty($row->physical_qty) }}</td>
                                <td class="text-end text-nowrap {{ $row->difference < 0 ? 'text-danger' : ($row->difference > 0 ? 'text-success' : '') }}">
                                    {{ $row->difference > 0 ? '+' : '' }}{{ Format::qty($row->difference) }}
                                </td>
                                @if ($isMaster)
                                    <td class="text-end">{{ Format::rupiah($row->cost_price) }}</td>
                                    <td class="text-end text-nowrap {{ $value < 0 ? 'text-danger' : ($value > 0 ? 'text-success' : '') }}">
                                        {{ Format::rupiah($value) }}
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                    @if ($isMaster)
                        <tfoot>
                            <tr>
                                <th colspan="6" class="text-end">Total nilai selisih</th>
                                <th class="text-end text-nowrap {{ $totalValue < 0 ? 'text-danger' : ($totalValue > 0 ? 'text-success' : '') }}">
                                    {{ Format::rupiah($totalValue) }}
                                </th>
                            </tr>
                        </tfoot>
                    @endif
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
                    <table class="table table-hover align-middle">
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
                                    <td class="fw-semibold">{{ $row->item->name }}</td>
                                    <td class="text-end">{{ Format::qty($row->system_qty, $row->item->unit) }}</td>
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
                                    <td class="text-end" data-difference>-</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="card-footer">
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check-lg me-1"></i>Simpan jumlah fisik
                        </button>
                    </div>
                </div>
            </div>
        </form>

        {{-- Finalisasi hanya untuk master. Form terpisah supaya tidak ikut menyimpan jumlah fisik. --}}
        @if (auth()->user()->isMaster())
            <form method="POST" action="{{ route('opnames.finalize', $opname) }}" class="card mt-3"
                  data-confirm="Stok barang akan disamakan dengan jumlah fisik dan tidak bisa dibatalkan. Pastikan jumlah fisik sudah disimpan."
                  data-confirm-title="Finalisasi opname?" data-confirm-button="Ya, finalisasi" data-confirm-variant="primary">
                @csrf
                <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-2">
                    <div>
                        <div class="fw-semibold">Finalisasi opname</div>
                        <div class="text-muted small">Simpan jumlah fisik dulu. Setelah final, stok disamakan dan opname tidak bisa diubah.</div>
                    </div>
                    <button type="submit" class="btn btn-success" data-loading-text="Memproses...">
                        <i class="bi bi-check2-circle me-1"></i>Finalisasi opname
                    </button>
                </div>
            </form>
        @endif

        @push('scripts')
        <script>
            // Selisih = jumlah fisik - stok sistem, dihitung setiap kali isian berubah
            function showDifference(input) {
                const cell = input.closest('tr').querySelector('[data-difference]');
                if (input.value === '') {
                    cell.textContent = '-';
                    cell.className = 'text-end';
                    return;
                }
                const diff = parseFloat(input.value) - parseFloat(input.dataset.system);
                cell.textContent = (diff > 0 ? '+' : '') + diff.toLocaleString('id-ID', { maximumFractionDigits: 2 });
                cell.className = 'text-end ' + (diff < 0 ? 'text-danger' : (diff > 0 ? 'text-success' : ''));
            }

            document.querySelectorAll('[data-physical]').forEach(function (input) {
                showDifference(input);
                input.addEventListener('input', function () { showDifference(input); });
            });
        </script>
        @endpush
    @endif
@endsection
