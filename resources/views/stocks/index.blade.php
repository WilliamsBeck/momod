@extends('layouts.app')

@section('title', 'Stok Barang')

@section('content')
    {{-- HPP, nilai stok, dan total nilai stok hanya untuk master. Admin cukup melihat jumlah stok dan status. --}}
    <x-page-header title="Stok Barang" subtitle="Posisi stok dan status per barang">
        @if (auth()->user()->isMaster())
            {{-- Hitung ulang stok minimum semua barang mode Otomatis dari riwayat penjualan --}}
            <form method="POST" action="{{ route('stocks.reorder-points') }}">
                @csrf
                <button type="submit" class="btn btn-outline-primary">
                    <i class="bi bi-arrow-repeat me-1"></i>Hitung ulang stok minimum
                </button>
            </form>
        @endif
    </x-page-header>

    <div class="card">
        <div class="card-header">
            @if ($errors->any())
                <div class="alert alert-danger py-2 mb-3">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="GET" action="{{ route('stocks.index') }}" class="row g-2 align-items-end">
                <div class="col-sm-6 col-lg-2">
                    <label for="category_id" class="form-label small mb-1">Kategori</label>
                    <select name="category_id" id="category_id" class="form-select form-select-sm">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-sm-6 col-lg-2">
                    <label for="supplier_id" class="form-label small mb-1">Supplier</label>
                    <select name="supplier_id" id="supplier_id" class="form-select form-select-sm">
                        <option value="">Semua supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-sm-6 col-lg-2">
                    <label for="status" class="form-label small mb-1">Status stok</label>
                    <select name="status" id="status" class="form-select form-select-sm">
                        <option value="">Semua status</option>
                        <option value="out" @selected(request('status') === 'out')>Habis</option>
                        <option value="low" @selected(request('status') === 'low')>Menipis</option>
                        <option value="safe" @selected(request('status') === 'safe')>Aman</option>
                    </select>
                </div>

                <div class="col-sm-6 col-lg-2">
                    <label for="date" class="form-label small mb-1">Posisi per tanggal</label>
                    <input type="date" name="date" id="date" value="{{ request('date') }}" class="form-control form-control-sm">
                </div>

                <div class="col-sm-6 col-lg-2">
                    <label for="q" class="form-label small mb-1">Pencarian</label>
                    <input type="search" name="q" id="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari kode atau nama">
                </div>

                <div class="col-sm-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
                    <a href="{{ route('stocks.index') }}" class="btn btn-sm btn-link">Reset</a>
                </div>
            </form>
        </div>

        @if ($date)
            <div class="card-body border-bottom py-2 text-muted small">
                Posisi stok per tanggal {{ $date->format('d/m/Y') }}. Stok dan HPP diambil dari pergerakan stok terakhir sampai akhir hari itu.
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th class="text-end">Stok</th>
                        <th class="text-end">Stok minimum</th>
                        <th>Mode</th>
                        <th>Status</th>
                        @if (auth()->user()->isMaster())
                            <th class="text-end">HPP</th>
                            <th class="text-end">Nilai stok</th>
                        @endif
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td class="text-nowrap">{{ $item->code }}</td>
                            <td class="fw-semibold">{{ $item->name }}</td>
                            <td>{{ $item->category->name }}</td>
                            <td class="text-end text-nowrap">
                                {{ number_format($item->display_stock, 2, ',', '.') }} {{ $item->unit }}
                            </td>
                            <td class="text-end text-nowrap">
                                @if (auth()->user()->isMaster())
                                    {{-- Master memilih mode dan angka. Mode Otomatis mengabaikan angka dan menghitung dari penjualan.
                                         Setelah simpan, kembali ke halaman ini dengan filter yang sama. --}}
                                    <form method="POST" action="{{ route('stocks.min-stock', $item) }}" class="d-inline-flex align-items-center gap-1">
                                        @csrf
                                        @method('PATCH')
                                        <select name="min_stock_mode" class="form-select form-select-sm" style="width: 7rem" aria-label="Mode stok minimum {{ $item->name }}">
                                            <option value="manual" @selected($item->min_stock_mode !== 'auto')>Manual</option>
                                            <option value="auto" @selected($item->min_stock_mode === 'auto')>Otomatis</option>
                                        </select>
                                        <input type="number" name="min_stock" value="{{ (float) $item->min_stock }}" min="0" step="0.01"
                                               class="form-control form-control-sm text-end" style="width: 5.5rem" aria-label="Stok minimum {{ $item->name }}">
                                        <span class="small text-muted">{{ $item->unit }}</span>
                                        <button type="submit" class="btn btn-sm btn-outline-success" title="Simpan stok minimum">
                                            <i class="bi bi-check-lg"></i>
                                        </button>
                                    </form>
                                @else
                                    {{ number_format($item->min_stock, 2, ',', '.') }} {{ $item->unit }}
                                @endif
                                {{-- Penjelasan angka dari ReorderPointCalculator, disiapkan di StockController --}}
                                <div class="small text-muted text-wrap mt-1">{{ $item->min_stock_note }}</div>
                            </td>
                            <td>
                                @if ($item->min_stock_mode === 'auto')
                                    <span class="badge text-bg-info">Otomatis</span>
                                @else
                                    <span class="badge text-bg-light border">Manual</span>
                                @endif
                            </td>
                            <td>
                                @if ($item->display_status === 'Habis')
                                    <span class="badge text-bg-danger">Habis</span>
                                @elseif ($item->display_status === 'Menipis')
                                    <span class="badge text-bg-warning">Menipis</span>
                                @else
                                    <span class="badge text-bg-success">Aman</span>
                                @endif
                            </td>
                            @if (auth()->user()->isMaster())
                                <td class="text-end text-nowrap">Rp {{ number_format($item->display_hpp, 0, ',', '.') }}</td>
                                <td class="text-end text-nowrap">Rp {{ number_format($item->display_value, 0, ',', '.') }}</td>
                            @endif
                            <td class="text-end text-nowrap">
                                <a href="{{ route('stock-cards.index', ['item_id' => $item->id]) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-journal-text me-1"></i>Kartu Stok
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isMaster() ? 10 : 8 }}" class="text-center text-muted py-4">
                                {{ request()->hasAny(['category_id', 'supplier_id', 'status', 'date', 'q']) ? 'Tidak ada barang yang cocok dengan filter.' : 'Belum ada barang.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if (auth()->user()->isMaster())
                    <tfoot>
                        <tr>
                            <th colspan="8" class="text-end">Total nilai stok</th>
                            <th class="text-end text-nowrap">Rp {{ number_format($totalValue, 0, ',', '.') }}</th>
                            <th></th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if ($items->hasPages())
            <div class="card-body border-top">
                {{ $items->links() }}
            </div>
        @endif
    </div>
@endsection
