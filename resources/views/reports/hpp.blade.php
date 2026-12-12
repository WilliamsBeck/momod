@extends('layouts.app')

@section('title', 'Laporan HPP')

@php
    // Format Rupiah laporan. Angka minus ditulis "-Rp 5.000".
    $rp = fn ($v) => ($v < -0.5 ? '-' : '') . 'Rp ' . number_format(abs($v), 0, ',', '.');
@endphp

@section('content')
    <x-page-header title="Laporan HPP" :subtitle="$period">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Kembali</a>
        {{-- Url yang sama dengan filter yang sedang dipakai, ditambah export=pdf --}}
        <a href="{{ route('reports.hpp', array_merge(request()->query(), ['export' => 'pdf'])) }}" class="btn btn-primary">
            <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF
        </a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('reports.hpp') }}" class="row g-2 align-items-end">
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
                        <a href="{{ route('reports.hpp') }}" class="btn btn-sm btn-link">Bulan ini</a>
                    @endif
                </div>
            </form>
            <div class="form-text">Kosongkan tanggal untuk memakai awal bulan ini sampai hari ini.</div>
        </div>
    </div>

    <div class="row g-3">
        {{-- Perhitungan HPP format akuntansi --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Perhitungan HPP</div>
                <div class="card-body">
                    <table class="table table-sm mb-0 hpp-statement">
                        <tbody>
                            <tr>
                                <td>Persediaan awal</td>
                                <td class="text-end text-nowrap">{{ $rp($totals['opening']) }}</td>
                            </tr>
                            <tr>
                                <td>Pembelian bersih</td>
                                <td class="text-end text-nowrap">{{ $rp($totals['purchase']) }}</td>
                            </tr>
                            <tr>
                                <td>Penyesuaian stok</td>
                                <td class="text-end text-nowrap">{{ $rp($totals['adjustment']) }}</td>
                            </tr>
                            <tr>
                                <td>Selisih stock opname</td>
                                <td class="text-end text-nowrap">{{ $rp($totals['opname']) }}</td>
                            </tr>
                            <tr class="fw-semibold">
                                <td>Barang tersedia untuk dijual</td>
                                <td class="text-end text-nowrap">{{ $rp($totals['available']) }}</td>
                            </tr>
                            <tr>
                                <td>Persediaan akhir</td>
                                <td class="text-end text-nowrap">({{ $rp($totals['closing']) }})</td>
                            </tr>
                            <tr class="fw-bold is-total">
                                <td>Harga Pokok Penjualan (HPP)</td>
                                <td class="text-end text-nowrap">{{ $rp($totals['hpp']) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        {{-- Penjelasan singkat cara membaca laporan --}}
        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-header fw-semibold">Cara membaca</div>
                <div class="card-body small">
                    <ul class="mb-0 ps-3 d-grid gap-2">
                        <li>Nilai persediaan = stok x HPP rata-rata pada tanggal itu, diambil dari kartu stok.</li>
                        <li>Persediaan awal adalah nilai persediaan sebelum tanggal awal, persediaan akhir pada akhir tanggal akhir.</li>
                        <li>Pembelian bersih sudah dikurangi pembelian yang dihapus.</li>
                        <li>Penyesuaian dan selisih opname bernilai minus kalau barang berkurang (rusak, hilang, atau kurang saat dihitung).</li>
                        <li>HPP adalah nilai barang yang terjual, sudah dikurangi penjualan yang di-refund. Angkanya sama dengan Total HPP di Laporan Laba Kotor untuk periode yang sama.</li>
                    </ul>
                </div>
            </div>
        </div>

        {{-- Rincian per barang --}}
        <div class="col-12">
            <div class="card">
                <div class="card-header fw-semibold">Rincian per barang</div>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Barang</th>
                                <th class="text-end">Persediaan awal</th>
                                <th class="text-end">Pembelian</th>
                                <th class="text-end">Penyesuaian dan opname</th>
                                <th class="text-end">Persediaan akhir</th>
                                <th class="text-end">HPP</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $row)
                                <tr>
                                    <td class="text-nowrap">{{ $row['code'] }}</td>
                                    <td class="fw-semibold">{{ $row['name'] }}</td>
                                    <td class="text-end text-nowrap">{{ $rp($row['opening']) }}</td>
                                    <td class="text-end text-nowrap">{{ $rp($row['purchase']) }}</td>
                                    <td class="text-end text-nowrap {{ $row['adjustment'] + $row['opname'] < -0.5 ? 'text-danger' : '' }}">{{ $rp($row['adjustment'] + $row['opname']) }}</td>
                                    <td class="text-end text-nowrap">{{ $rp($row['closing']) }}</td>
                                    <td class="text-end text-nowrap fw-semibold">{{ $rp($row['hpp']) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Belum ada persediaan atau mutasi stok pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
