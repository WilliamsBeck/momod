@extends('layouts.app')

@section('title', $adjustment->code)

@section('content')
    @php
        // Kerugian = baris yang alasannya bertanda is_loss
        $lossTotal = $adjustment->items
            ->filter(fn ($line) => $line->adjustmentReason->is_loss)
            ->sum(fn ($line) => $line->quantity * $line->cost_price);
    @endphp

    <x-page-header :title="$adjustment->code" :subtitle="\Carbon\Carbon::parse($adjustment->adjustment_date)->format('d/m/Y H:i') . ' · ' . $adjustment->reasonSummary()">
        {{-- Terkunci kalau sudah ada stock opname sesudah penyesuaian ini (BR-19) --}}
        @if (\App\Support\PeriodLock::isLocked($adjustment->adjustment_date))
            <x-locked-badge :text="'Terkunci (opname ' . \App\Support\PeriodLock::lockedUntil()->format('d/m/Y') . ')'" />
        @elseif (auth()->user()->isMaster())
            <x-delete-button :action="route('adjustments.destroy', $adjustment)" />
        @endif
        <a href="{{ route('adjustments.index') }}" class="btn btn-outline-secondary">Kembali</a>
    </x-page-header>

    <div class="row g-3">
        <div class="col-lg-8">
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
                                <th class="text-end">HPP per satuan</th>
                                <th class="text-end">Nilai</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($adjustment->items as $line)
                                @php($isIn = $line->adjustmentReason->direction === 'in')
                                <tr>
                                    <td>{{ $line->item->code }}</td>
                                    <td class="fw-semibold">{{ $line->item->name }}</td>
                                    <td>
                                        {{ $line->adjustmentReason->name }}
                                        <span class="badge {{ $isIn ? 'text-bg-success' : 'text-bg-danger' }} ms-1">{{ $isIn ? '+ Tambah' : '- Kurang' }}</span>
                                    </td>
                                    <td class="text-end text-nowrap {{ $isIn ? 'text-success' : 'text-danger' }}">
                                        {{ $isIn ? '+' : '-' }}{{ number_format($line->quantity, 2, ',', '.') }} {{ $line->item->unit }}
                                    </td>
                                    <td class="text-end text-nowrap">Rp {{ number_format($line->cost_price, 0, ',', '.') }}</td>
                                    <td class="text-end text-nowrap">Rp {{ number_format($line->quantity * $line->cost_price, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($lossTotal > 0)
                    <div class="card-body border-top d-flex justify-content-between">
                        <span class="fw-semibold">Total kerugian</span>
                        <span class="fw-bold">Rp {{ number_format($lossTotal, 0, ',', '.') }}</span>
                    </div>
                @endif
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header">Informasi</div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-5">Alasan</dt>
                        <dd class="col-7">{{ $adjustment->reasonSummary() }}</dd>

                        <dt class="col-5">Petugas</dt>
                        <dd class="col-7">{{ $adjustment->user->name }}</dd>

                        <dt class="col-5">Catatan</dt>
                        <dd class="col-7 mb-0">{{ $adjustment->note }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header">Foto bukti</div>
                <div class="card-body">
                    @if ($adjustment->evidence_image)
                        <a href="{{ asset('storage/' . $adjustment->evidence_image) }}" target="_blank">
                            <img src="{{ asset('storage/' . $adjustment->evidence_image) }}" alt="Foto bukti {{ $adjustment->code }}" class="img-fluid rounded border">
                        </a>
                    @else
                        <span class="text-muted">Tidak ada foto bukti.</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
