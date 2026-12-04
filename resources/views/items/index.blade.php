@extends('layouts.app')

@section('title', 'Barang')

@section('content')
    {{-- Halaman Master Data: tanpa stok saat ini, status stok, dan HPP. Info stok ada di modul Stok (/stocks). --}}
    <x-page-header title="Barang" subtitle="Data dasar barang dan harga" :create-url="route('items.create')">
        @if (auth()->user()->isMaster())
            <a href="{{ route('units.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-rulers me-1"></i>Kelola Satuan
            </a>
        @endif
    </x-page-header>

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Daftar barang</span>
            <form method="GET" action="{{ route('items.index') }}" class="d-flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama atau kode">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Gambar</th>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th>Supplier</th>
                        <th>Satuan</th>
                        <th class="text-end">Harga beli</th>
                        <th class="text-end">Harga jual</th>
                        <th class="text-end">Stok minimum</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>
                                @if ($item->image_path)
                                    <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->name }}" width="40" height="40" class="rounded object-fit-cover">
                                @else
                                    <span class="d-inline-block bg-body-tertiary rounded p-2 text-secondary"><i class="bi bi-image"></i></span>
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $item->code }}</td>
                            <td class="fw-semibold">{{ $item->name }}</td>
                            <td>{{ $item->category->name }}</td>
                            <td class="text-muted small">{{ $item->suppliers->pluck('name')->implode(', ') ?: '-' }}</td>
                            <td>{{ $item->unit }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format($item->buy_price, 0, ',', '.') }}</td>
                            <td class="text-end text-nowrap">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</td>
                            <td class="text-end text-nowrap">{{ number_format($item->min_stock, 2, ',', '.') }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('items.show', $item) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('items.edit', $item) }}" class="btn btn-sm btn-outline-secondary" title="Ubah"><i class="bi bi-pencil"></i></a>
                                <x-delete-button :action="route('items.destroy', $item)" label="" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="text-center text-muted py-4">
                                {{ request('q') ? 'Barang tidak ditemukan.' : 'Belum ada barang.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="card-body border-top">
                {{ $items->links() }}
            </div>
        @endif
    </div>
@endsection
