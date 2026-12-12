@extends('layouts.app')

@section('title', 'Laporan Laba Kotor')

@section('content')
    <x-page-header title="Laporan Laba Kotor" :subtitle="$period">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Kembali</a>
        {{-- Url yang sama dengan filter yang sedang dipakai, ditambah export=pdf --}}
        <a href="{{ route('reports.profit', array_merge(request()->query(), ['export' => 'pdf'])) }}" class="btn btn-primary">
            <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF
        </a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('reports.profit') }}" class="row g-2 align-items-end">
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <label for="date_from" class="form-label mb-1">Dari tanggal</label>
                    <input type="date" name="date_from" id="date_from" value="{{ $dateFrom }}" max="{{ now()->toDateString() }}"
                           class="form-control form-control-sm @error('date_from') is-invalid @enderror">
                    @error('date_from')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <label for="date_to" class="form-label mb-1">Sampai tanggal</label>
                    <input type="date" name="date_to" id="date_to" value="{{ $dateTo }}" max="{{ now()->toDateString() }}"
                           class="form-control form-control-sm @error('date_to') is-invalid @enderror">
                    @error('date_to')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
                    @if (request('date_from') || request('date_to'))
                        <a href="{{ route('reports.profit') }}" class="btn btn-sm btn-link">Bulan ini</a>
                    @endif
                </div>
            </form>
            <div class="form-text">Kosongkan tanggal untuk memakai awal bulan ini sampai hari ini.</div>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Barang</th>
                        <th class="text-end">Terjual</th>
                        <th class="text-end">Omzet</th>
                        <th class="text-end">HPP</th>
                        <th class="text-end">Laba kotor</th>
                        <th class="text-end">Margin</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $row)
                        <tr>
                            <td class="text-nowrap">{{ $row['code'] }}</td>
                            <td>{{ $row['name'] }}</td>
                            <td class="text-end text-nowrap">{{ number_format($row['quantity'], 2, ',', '.') }} {{ $row['unit'] }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format($row['revenue'], 0, ',', '.') }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format($row['cost'], 0, ',', '.') }}</td>
                            <td class="text-end text-nowrap {{ $row['profit'] < 0 ? 'text-danger' : '' }}">Rp {{ number_format($row['profit'], 0, ',', '.') }}</td>
                            <td class="text-end text-nowrap">{{ number_format($row['margin'], 2, ',', '.') }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada penjualan pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="6" class="text-end">Total omzet</th>
                        <th class="text-end text-nowrap">Rp {{ number_format($totals['revenue'], 0, ',', '.') }}</th>
                    </tr>
                    <tr>
                        <th colspan="6" class="text-end">Total HPP</th>
                        <th class="text-end text-nowrap">Rp {{ number_format($totals['cost'], 0, ',', '.') }}</th>
                    </tr>
                    <tr>
                        <th colspan="6" class="text-end">Total diskon</th>
                        <th class="text-end text-nowrap">Rp {{ number_format($totals['discount'], 0, ',', '.') }}</th>
                    </tr>
                    <tr>
                        <th colspan="6" class="text-end">Laba kotor bersih</th>
                        <th class="text-end text-nowrap {{ $totals['net'] < 0 ? 'text-danger' : '' }}">Rp {{ number_format($totals['net'], 0, ',', '.') }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
        <div class="card-body border-top">
            <div class="text-muted small">Laba kotor per barang dihitung sebelum diskon nota. Diskon dikurangkan satu kali pada laba kotor bersih.</div>
        </div>
    </div>
@endsection
