@extends('layouts.app')

@section('title', 'Kartu Stok')

@section('content')
    <x-page-header title="Kartu Stok" :subtitle="$item ? $item->name . ' — ' . $item->code : 'Pilih barang untuk melihat pergerakan stok'">
        <a href="{{ route('stocks.index') }}" class="btn btn-outline-secondary">Kembali ke Stok Barang</a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-header">
            @if ($errors->any())
                <div class="alert alert-danger py-2 mb-3">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="GET" action="{{ route('stock-cards.index') }}" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label for="item_id" class="form-label small mb-1">Barang</label>
                    <select name="item_id" id="item_id" class="form-select form-select-sm">
                        <option value="">Pilih barang</option>
                        @foreach ($items as $option)
                            <option value="{{ $option->id }}" @selected(request('item_id') == $option->id)>
                                {{ $option->code }} — {{ $option->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-sm-6 col-md-2">
                    <label for="from" class="form-label small mb-1">Dari tanggal</label>
                    <input type="date" name="from" id="from" value="{{ request('from') }}" class="form-control form-control-sm">
                </div>

                <div class="col-sm-6 col-md-2">
                    <label for="to" class="form-label small mb-1">Sampai tanggal</label>
                    <input type="date" name="to" id="to" value="{{ request('to') }}" class="form-control form-control-sm">
                </div>

                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
                    <a href="{{ route('stock-cards.index') }}" class="btn btn-sm btn-link">Reset</a>
                </div>
            </form>
        </div>
    </div>

    @if (! $item)
        <div class="card">
            <div class="card-body text-center text-muted py-5">
                <i class="bi bi-journal-text fs-1 d-block mb-2"></i>
                <div class="fw-semibold">Pilih barang untuk melihat kartu stok.</div>
                <div class="small">Kartu stok menampilkan pergerakan masuk, keluar, saldo, dan petugas.</div>
            </div>
        </div>
    @else
        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6 col-lg-3">
                        <div class="text-muted small">Kode</div>
                        <div class="fw-semibold">{{ $item->code }}</div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="text-muted small">Kategori</div>
                        <div>{{ $item->category->name }}</div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="text-muted small">Satuan</div>
                        <div>{{ $item->unit }}</div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="text-muted small">Status stok saat ini</div>
                        @if ($item->stockStatus() === 'Habis')
                            <span class="badge text-bg-danger">Habis</span>
                        @elseif ($item->stockStatus() === 'Menipis')
                            <span class="badge text-bg-warning">Menipis</span>
                        @else
                            <span class="badge text-bg-success">Aman</span>
                        @endif
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="text-muted small">Stok saat ini</div>
                        <div>{{ number_format($item->stock, 2, ',', '.') }} {{ $item->unit }}</div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="text-muted small">Stok minimum</div>
                        <div>{{ number_format($item->min_stock, 2, ',', '.') }} {{ $item->unit }}</div>
                    </div>
                    @if (auth()->user()->isMaster())
                        <div class="col-sm-6 col-lg-3">
                            <div class="text-muted small">HPP rata-rata</div>
                            <div>Rp {{ number_format($item->avg_cost, 0, ',', '.') }}</div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="stat-label">Saldo awal{{ $from ? ' per ' . $from->format('d/m/Y') : '' }}</div>
                    <div class="stat-value">{{ number_format($opening, 2, ',', '.') }} {{ $item->unit }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="stat-label">Total masuk</div>
                    <div class="stat-value text-success">{{ number_format($totalIn, 2, ',', '.') }} {{ $item->unit }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="stat-label">Total keluar</div>
                    <div class="stat-value text-danger">{{ number_format($totalOut, 2, ',', '.') }} {{ $item->unit }}</div>
                </div></div>
            </div>
            <div class="col-sm-6 col-lg-3">
                <div class="card"><div class="card-body">
                    <div class="stat-label">Saldo akhir{{ $to ? ' per ' . $to->format('d/m/Y') : '' }}</div>
                    <div class="stat-value">{{ number_format($closing, 2, ',', '.') }} {{ $item->unit }}</div>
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
                                <td class="text-end text-nowrap">{{ number_format($opening, 2, ',', '.') }} {{ $item->unit }}</td>
                                @if (auth()->user()->isMaster())
                                    <td></td>
                                @endif
                                <td></td>
                            </tr>
                        @endif

                        @forelse ($movements as $movement)
                            <tr>
                                <td class="text-nowrap">{{ $movement->created_at->format('d/m/Y H:i') }}</td>
                                <td>
                                    @if ($movement->type === 'purchase')
                                        <span class="badge text-bg-success">Pembelian</span>
                                    @elseif ($movement->type === 'sale')
                                        <span class="badge text-bg-primary">Penjualan</span>
                                    @elseif ($movement->type === 'adjustment')
                                        <span class="badge text-bg-warning">Penyesuaian</span>
                                    @elseif ($movement->type === 'opname')
                                        <span class="badge text-bg-info">Stock Opname</span>
                                    @elseif ($movement->type === 'void')
                                        <span class="badge text-bg-danger">Pembatalan</span>
                                    @else
                                        <span class="badge text-bg-secondary">{{ $typeLabels[$movement->type] ?? $movement->type }}</span>
                                    @endif
                                </td>
                                <td class="text-nowrap">{{ $movement->reference_code }}</td>
                                <td class="text-end text-nowrap">{{ number_format($movement->qty_in, 2, ',', '.') }}</td>
                                <td class="text-end text-nowrap">{{ number_format($movement->qty_out, 2, ',', '.') }}</td>
                                <td class="text-end text-nowrap">{{ number_format($movement->stock_after, 2, ',', '.') }}</td>
                                @if (auth()->user()->isMaster())
                                    <td class="text-end text-nowrap">Rp {{ number_format($movement->cost_price, 0, ',', '.') }}</td>
                                @endif
                                <td>{{ $movement->user->name }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ auth()->user()->isMaster() ? 8 : 7 }}" class="text-center text-muted py-4">Belum ada pergerakan stok untuk barang ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($movements->hasPages())
                <div class="card-body border-top">
                    {{ $movements->links() }}
                </div>
            @endif
        </div>

        <p class="text-muted small mt-3 mb-0">
            Tanggal pergerakan memakai waktu pencatatan sistem (stock_movements.created_at), bukan tanggal dokumen pembelian.
        </p>
    @endif
@endsection
