@extends('layouts.app')

@section('title', 'Penyesuaian Stok')

@section('content')
    <x-page-header title="Penyesuaian stok" subtitle="Koreksi stok di luar pembelian dan penjualan">
        @if (auth()->user()->isMaster())
            <a href="{{ route('adjustment-reasons.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-gear me-1"></i>Kelola Alasan
            </a>
        @endif
        <a href="{{ route('adjustments.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Tambah penyesuaian
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('adjustments.index') }}" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label for="date_from" class="form-label mb-1">Dari tanggal</label>
                    <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm @error('date_from') is-invalid @enderror">
                    @error('date_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label for="date_to" class="form-label mb-1">Sampai tanggal</label>
                    <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm @error('date_to') is-invalid @enderror">
                    @error('date_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-md-3">
                    <label for="reason" class="form-label mb-1">Alasan</label>
                    <select id="reason" name="reason" class="form-select form-select-sm">
                        <option value="">Semua</option>
                        @foreach ($reasons as $reason)
                            <option value="{{ $reason->id }}" @selected(request('reason') == $reason->id)>{{ $reason->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
                    <a href="{{ route('adjustments.index') }}" class="btn btn-sm btn-link">Reset</a>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>Alasan</th>
                        <th class="text-end">Jumlah barang</th>
                        <th>Petugas</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($adjustments as $adjustment)
                        <tr>
                            <td class="fw-semibold">{{ $adjustment->code }}</td>
                            <td>{{ \Carbon\Carbon::parse($adjustment->adjustment_date)->format('d/m/Y H:i') }}</td>
                            {{-- Ringkasan alasan per baris, misalnya "Rusak (2), Hilang (1)" --}}
                            <td>{{ $adjustment->reasonSummary() }}</td>
                            <td class="text-end">{{ $adjustment->items_count }}</td>
                            <td>{{ $adjustment->user->name }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('adjustments.show', $adjustment) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                {{ request()->hasAny(['date_from', 'date_to', 'reason']) ? 'Penyesuaian tidak ditemukan.' : 'Belum ada penyesuaian stok.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($adjustments->hasPages())
            <div class="card-body border-top">
                {{ $adjustments->links() }}
            </div>
        @endif
    </div>
@endsection
