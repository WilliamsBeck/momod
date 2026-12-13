@extends('layouts.app')

@section('title', 'Kartu Stok')

@section('content')
    <x-page-header title="Kartu Stok" :subtitle="$item ? $item->code . ', ' . $item->name : 'Pilih barang untuk melihat pergerakan stok'"
                   :breadcrumb="['Stok Barang' => route('stocks.index'), 'Kartu Stok' => null]">
        <a href="{{ route('stocks.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Stok Barang
        </a>
    </x-page-header>

    @if ($errors->any())
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-circle-fill"></i>
            <span>{{ $errors->first() }}</span>
        </div>
    @endif

    <x-filter-bar :action="route('stock-cards.index')">
        <div class="col-md-5">
            <label for="item_id" class="form-label">Barang</label>
            <select name="item_id" id="item_id" class="form-select form-select-sm">
                <option value="">Pilih barang</option>
                @foreach ($items as $option)
                    <option value="{{ $option->id }}" @selected(request('item_id') == $option->id)>{{ $option->code }}, {{ $option->name }}{{ $option->is_active ? '' : ' (nonaktif)' }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-6 col-md-2">
            <label for="from" class="form-label">Dari tanggal</label>
            <input type="date" name="from" id="from" value="{{ request('from') }}" class="form-control form-control-sm">
        </div>
        <div class="col-sm-6 col-md-2">
            <label for="to" class="form-label">Sampai tanggal</label>
            <input type="date" name="to" id="to" value="{{ request('to') }}" class="form-control form-control-sm">
        </div>
    </x-filter-bar>

    @if (! $item)
        <div class="card">
            <x-empty-state icon="journal-text" message="Pilih barang untuk melihat kartu stok: pergerakan masuk, keluar, saldo, dan petugas." />
        </div>
    @else
        <div class="card mb-3">
            <div class="card-header">Informasi barang</div>
            <div class="card-body">
                <div class="info-grid">
                    <x-info-item label="Kode">{{ $item->code }}</x-info-item>
                    <x-info-item label="Kategori">{{ $item->category->name }}</x-info-item>
                    <x-info-item label="Satuan">{{ $item->unit }}</x-info-item>
                    <x-info-item label="Status stok saat ini"><x-status-badge :status="$item->stockStatus()" /></x-info-item>
                    <x-info-item label="Stok saat ini">{{ Format::qty($item->stock, $item->unit) }}</x-info-item>
                    <x-info-item label="Stok minimum">{{ Format::qty($item->min_stock, $item->unit) }}</x-info-item>
                    @if (auth()->user()->isMaster())
                        <x-info-item label="HPP rata-rata">{{ Format::rupiah($item->avg_cost) }}</x-info-item>
                    @endif
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="stat-label">Saldo awal{{ $from ? ' per ' . $from->format('d/m/Y') : '' }}</div>
                    <div class="stat-value">{{ Format::qty($opening, $item->unit) }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="stat-label">Total masuk</div>
                    <div class="stat-value text-success">{{ Format::qty($totalIn, $item->unit) }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="stat-label">Total keluar</div>
                    <div class="stat-value text-danger">{{ Format::qty($totalOut, $item->unit) }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="stat-label">Saldo akhir{{ $to ? ' per ' . $to->format('d/m/Y') : '' }}</div>
                    <div class="stat-value">{{ Format::qty($closing, $item->unit) }}</div>
                </div></div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">Pergerakan stok</div>

            <div class="table-responsive">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Tipe</th>
                            <th>Referensi</th>
                            <th class="text-end">Masuk</th>
                            <th class="text-end">Keluar</th>
                            <th class="text-end">Saldo</th>
                            @if (auth()->user()->isMaster())
                                <th class="text-end">HPP</th>
                            @endif
                            <th>Petugas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($movements->onFirstPage())
                            <tr class="table-light">
                                <td colspan="3" class="fw-semibold">
                                    Saldo awal{{ $from ? ' per ' . $from->format('d/m/Y') : '' }}
                                </td>
                                <td class="text-end">-</td>
                                <td class="text-end">-</td>
                                <td class="text-end">{{ Format::qty($opening, $item->unit) }}</td>
                                @if (auth()->user()->isMaster())
                                    <td></td>
                                @endif
                                <td></td>
                            </tr>
                        @endif

                        @forelse ($movements as $movement)
                            <tr>
                                <td class="text-nowrap">{{ Format::tanggalJam($movement->created_at) }}</td>
                                <td><x-status-badge :status="$movement->type" :label="$typeLabels[$movement->type] ?? null" /></td>
                                <td class="text-nowrap">{{ $movement->reference_code }}</td>
                                <td class="text-end">{{ Format::qty($movement->qty_in) }}</td>
                                <td class="text-end">{{ Format::qty($movement->qty_out) }}</td>
                                <td class="text-end fw-semibold">{{ Format::qty($movement->stock_after) }}</td>
                                @if (auth()->user()->isMaster())
                                    <td class="text-end">{{ Format::rupiah($movement->cost_price) }}</td>
                                @endif
                                <td>{{ $movement->user->name }}</td>
                            </tr>
                        @empty
                            <x-empty-state :colspan="auth()->user()->isMaster() ? 8 : 7" message="Belum ada pergerakan stok untuk barang ini." />
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-pagination :paginator="$movements" />
        </div>

        <p class="text-muted small mt-3 mb-0">
            Tanggal pergerakan memakai waktu pencatatan sistem (stock_movements.created_at), bukan tanggal dokumen pembelian.
        </p>
    @endif
@endsection
