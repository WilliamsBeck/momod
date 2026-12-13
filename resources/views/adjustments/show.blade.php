@extends('layouts.app')

@section('title', $adjustment->code)

@section('content')
    @php
        // HPP dan nilai Rupiah hanya untuk master. Admin cukup melihat barang, alasan, dan jumlah.
        $isMaster = auth()->user()->isMaster();

        // Kerugian = baris yang alasannya bertanda is_loss
        $lossTotal = $adjustment->items
            ->filter(fn ($line) => $line->adjustmentReason->is_loss)
            ->sum(fn ($line) => $line->quantity * $line->cost_price);
    @endphp

    <x-page-header :title="$adjustment->code" subtitle="Penyesuaian stok"
                   :breadcrumb="['Penyesuaian Stok' => route('adjustments.index'), $adjustment->code => null]">
        <a href="{{ route('adjustments.index') }}" class="btn btn-outline-secondary">Kembali</a>
        {{-- Terkunci kalau sudah ada stock opname sesudah penyesuaian ini (BR-19) --}}
        @if (\App\Support\PeriodLock::isLocked($adjustment->adjustment_date))
            <x-locked-badge :text="'Terkunci (opname ' . \App\Support\PeriodLock::lockedUntil()->format('d/m/Y') . ')'" />
        @elseif ($isMaster)
            <x-delete-button :action="route('adjustments.destroy', $adjustment)" :small="false" />
        @endif
    </x-page-header>

    <div class="card mb-3">
        <div class="card-header">Informasi penyesuaian</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md">
                    <div class="info-grid">
                        <x-info-item label="Tanggal">{{ Format::tanggalJam($adjustment->adjustment_date) }}</x-info-item>
                        <x-info-item label="Alasan">{{ $adjustment->reasonSummary() }}</x-info-item>
                        <x-info-item label="Petugas">{{ $adjustment->user->name }}</x-info-item>
                        <x-info-item label="Catatan" wide>{{ $adjustment->note }}</x-info-item>
                    </div>
                </div>
                <div class="col-md-auto">
                    <div class="info-label">Foto bukti</div>
                    @if ($adjustment->evidence_image)
                        <a href="{{ asset('storage/' . $adjustment->evidence_image) }}" target="_blank">
                            <img src="{{ asset('storage/' . $adjustment->evidence_image) }}" alt="Foto bukti {{ $adjustment->code }}" class="evidence-thumb">
                        </a>
                    @else
                        <div class="info-value">-</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Barang ({{ $adjustment->items->count() }})</div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Alasan</th>
                        <th class="text-end">Jumlah</th>
                        @if ($isMaster)
                            <th class="text-end">HPP per satuan</th>
                            <th class="text-end">Nilai</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($adjustment->items as $line)
                        @php($isIn = $line->adjustmentReason->direction === 'in')
                        <tr>
                            <td class="text-nowrap">{{ $line->item->code }}</td>
                            <td class="fw-semibold">{{ $line->item->name }}</td>
                            <td class="text-nowrap">
                                {{ $line->adjustmentReason->name }}
                                <x-status-badge :status="$line->adjustmentReason->direction" :label="$isIn ? 'Tambah' : 'Kurang'" class="ms-1" />
                            </td>
                            <td class="text-end {{ $isIn ? 'text-success' : 'text-danger' }}">
                                {{ $isIn ? '+' : '-' }}{{ Format::qty($line->quantity, $line->item->unit) }}
                            </td>
                            @if ($isMaster)
                                <td class="text-end">{{ Format::rupiah($line->cost_price) }}</td>
                                <td class="text-end">{{ Format::rupiah($line->quantity * $line->cost_price) }}</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($isMaster && $lossTotal > 0)
            <div class="card-footer">
                <div class="totals">
                    <div class="totals-row is-total"><span>Total kerugian</span><span>{{ Format::rupiah($lossTotal) }}</span></div>
                </div>
            </div>
        @endif
    </div>
@endsection
