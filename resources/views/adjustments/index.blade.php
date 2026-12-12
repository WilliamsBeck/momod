@extends('layouts.app')

@section('title', 'Penyesuaian Stok')

@section('content')
    <x-page-header title="Penyesuaian Stok" subtitle="Koreksi stok di luar pembelian dan penjualan"
                   :create-url="route('adjustments.create')" create-label="Tambah penyesuaian">
        @if (auth()->user()->isMaster())
            <a href="{{ route('adjustment-reasons.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-gear me-1"></i>Kelola Alasan
            </a>
        @endif
    </x-page-header>

    <x-filter-bar :action="route('adjustments.index')">
        <div class="col-sm-6 col-lg-2">
            <label for="date_from" class="form-label">Dari tanggal</label>
            <input type="date" id="date_from" name="date_from" value="{{ request('date_from') }}" class="form-control form-control-sm @error('date_from') is-invalid @enderror">
            @error('date_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-sm-6 col-lg-2">
            <label for="date_to" class="form-label">Sampai tanggal</label>
            <input type="date" id="date_to" name="date_to" value="{{ request('date_to') }}" class="form-control form-control-sm @error('date_to') is-invalid @enderror">
            @error('date_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-sm-8 col-lg-3">
            <label for="reason" class="form-label">Alasan</label>
            <select id="reason" name="reason" class="form-select form-select-sm">
                <option value="">Semua</option>
                @foreach ($reasons as $reason)
                    <option value="{{ $reason->id }}" @selected(request('reason') == $reason->id)>{{ $reason->name }}</option>
                @endforeach
            </select>
        </div>
    </x-filter-bar>

    <div class="card">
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
                            <td class="text-nowrap fw-semibold">{{ $adjustment->code }}</td>
                            <td class="text-nowrap">{{ Format::tanggalJam($adjustment->adjustment_date) }}</td>
                            {{-- Ringkasan alasan per baris, misalnya "Rusak (2), Hilang (1)" --}}
                            <td>{{ $adjustment->reasonSummary() }}</td>
                            <td class="text-end">{{ $adjustment->items_count }}</td>
                            <td>{{ $adjustment->user->name }}</td>
                            <td class="text-end">
                                <x-row-actions :show="route('adjustments.show', $adjustment)" />
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="6"
                                       :message="request()->hasAny(['date_from', 'date_to', 'reason']) ? 'Penyesuaian tidak ditemukan.' : 'Belum ada penyesuaian stok.'"
                                       :action-url="request()->hasAny(['date_from', 'date_to', 'reason']) ? null : route('adjustments.create')" action-label="Tambah penyesuaian" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$adjustments" />
    </div>
@endsection
