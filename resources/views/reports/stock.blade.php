@extends('layouts.app')

@section('title', 'Laporan Stok')

@section('content')
    <x-page-header title="Laporan Stok" :subtitle="$period">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Kembali</a>
        {{-- Url yang sama dengan filter yang sedang dipakai, ditambah export=pdf --}}
        <a href="{{ route('reports.stock', array_merge(request()->query(), ['export' => 'pdf'])) }}" class="btn btn-primary">
            <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF
        </a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('reports.stock') }}" class="row g-2 align-items-end">
                <div class="col-sm-6 col-md-4 col-lg-3">
                    <label for="date" class="form-label mb-1">Posisi per tanggal</label>
                    <input type="date" name="date" id="date" value="{{ request('date') }}" max="{{ now()->toDateString() }}"
                           class="form-control form-control-sm @error('date') is-invalid @enderror">
                    @error('date')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
                    @if (request('date'))
                        <a href="{{ route('reports.stock') }}" class="btn btn-sm btn-link">Posisi saat ini</a>
                    @endif
                </div>
            </form>
            <div class="form-text">Kosongkan tanggal untuk melihat posisi saat ini.</div>
        </div>
    </div>

    @php
        // Admin melihat posisi stok saja, tanpa HPP dan nilai Rupiah
        $isMaster = auth()->user()->isMaster();
        $columns = $isMaster ? 6 : 4;
    @endphp

    <div class="card">
        <div class="table-responsive">
            <table class="table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Barang</th>
                        <th class="text-end">Stok</th>
                        <th>Satuan</th>
                        @if ($isMaster)
                            <th class="text-end">HPP</th>
                            <th class="text-end">Nilai stok</th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($groups as $group)
                        <tr class="table-light">
                            <th colspan="{{ $columns }}">{{ $group['name'] }}</th>
                        </tr>
                        @foreach ($group['rows'] as $row)
                            <tr>
                                <td class="text-nowrap">{{ $row['code'] }}</td>
                                <td>{{ $row['name'] }}</td>
                                <td class="text-end text-nowrap">{{ number_format($row['stock'], 2, ',', '.') }}</td>
                                <td>{{ $row['unit'] }}</td>
                                @if ($isMaster)
                                    <td class="text-end text-nowrap">{{ $row['cost'] === null ? '-' : 'Rp ' . number_format($row['cost'], 0, ',', '.') }}</td>
                                    <td class="text-end text-nowrap">Rp {{ number_format($row['value'], 0, ',', '.') }}</td>
                                @endif
                            </tr>
                        @endforeach
                        @if ($isMaster)
                            <tr>
                                <td colspan="5" class="text-end fw-semibold">Subtotal {{ $group['name'] }}</td>
                                <td class="text-end text-nowrap fw-semibold">Rp {{ number_format($group['subtotal'], 0, ',', '.') }}</td>
                            </tr>
                        @endif
                    @empty
                        <tr>
                            <td colspan="{{ $columns }}" class="text-center text-muted py-4">Belum ada barang.</td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($isMaster)
                    <tfoot>
                        <tr>
                            <th colspan="5" class="text-end">Total nilai stok</th>
                            <th class="text-end text-nowrap">Rp {{ number_format($grandTotal, 0, ',', '.') }}</th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
