@extends('layouts.app')

@section('title', 'Laporan Kerugian')

@section('content')
    <x-page-header title="Laporan Kerugian" :subtitle="$period">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Kembali</a>
        {{-- Url yang sama dengan filter yang sedang dipakai, ditambah export=pdf --}}
        <a href="{{ route('reports.losses', array_merge(request()->query(), ['export' => 'pdf'])) }}" class="btn btn-primary">
            <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF
        </a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('reports.losses') }}" class="row g-2 align-items-end">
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
                        <a href="{{ route('reports.losses') }}" class="btn btn-sm btn-link">Bulan ini</a>
                    @endif
                </div>
            </form>
            <div class="form-text">Kosongkan tanggal untuk memakai awal bulan ini sampai hari ini.</div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        {{-- Tabel 1: dikelompokkan per alasan penyesuaian --}}
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">Kerugian per alasan</div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Alasan</th>
                                <th class="text-end">Jumlah kejadian</th>
                                <th class="text-end">Nilai kerugian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($reasons as $row)
                                <tr>
                                    <td>{{ $row['name'] }}</td>
                                    <td class="text-end text-nowrap">{{ number_format($row['incidents'], 0, ',', '.') }}</td>
                                    <td class="text-end text-nowrap">Rp {{ number_format($row['value'], 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center text-muted py-4">Tidak ada kerugian pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" class="text-end">Total</th>
                                <th class="text-end text-nowrap">Rp {{ number_format($reasons->sum('value'), 0, ',', '.') }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>

        {{-- Tabel 2: dikelompokkan per barang --}}
        <div class="col-xl-6">
            <div class="card h-100">
                <div class="card-header">Kerugian per barang</div>

                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Barang</th>
                                <th class="text-end">Jumlah</th>
                                <th class="text-end">Nilai kerugian</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($items as $row)
                                <tr>
                                    <td class="text-nowrap">{{ $row['code'] }}</td>
                                    <td>{{ $row['name'] }}</td>
                                    <td class="text-end text-nowrap">{{ number_format($row['quantity'], 2, ',', '.') }} {{ $row['unit'] }}</td>
                                    <td class="text-end text-nowrap">Rp {{ number_format($row['value'], 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-4">Tidak ada kerugian pada periode ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="3" class="text-end">Total</th>
                                <th class="text-end text-nowrap">Rp {{ number_format($items->sum('value'), 0, ',', '.') }}</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div class="text-muted small">Grand total kerugian (barang rusak, hilang, dan kedaluwarsa)</div>
            <div class="fs-4 fw-semibold text-danger">Rp {{ number_format($grandTotal, 0, ',', '.') }}</div>
        </div>
    </div>
@endsection
