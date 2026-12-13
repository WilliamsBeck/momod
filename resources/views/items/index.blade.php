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

    <x-filter-bar :action="route('items.index')">
        <div class="col-sm-8 col-lg-4">
            <label for="q" class="form-label">Pencarian</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama atau kode" autofocus>
        </div>
        <div class="col-sm-4 col-lg-2">
            <label for="status" class="form-label">Status</label>
            <select name="status" id="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
        </div>
    </x-filter-bar>

    <div class="card">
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
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>
                                @if ($item->image_path)
                                    <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->name }}" width="40" height="40" class="item-thumb">
                                @else
                                    <span class="item-thumb item-thumb-empty"><i class="bi bi-image"></i></span>
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $item->code }}</td>
                            <td class="fw-semibold">{{ $item->name }}</td>
                            <td>{{ $item->category->name }}</td>
                            <td class="text-muted small col-wide">{{ $item->suppliers->pluck('name')->implode(', ') ?: '-' }}</td>
                            <td>{{ $item->unit }}</td>
                            <td class="text-end">{{ Format::rupiah($item->buy_price) }}</td>
                            <td class="text-end">{{ Format::rupiah($item->sell_price) }}</td>
                            <td class="text-end">{{ Format::qty($item->min_stock) }}</td>
                            <td><x-status-badge :status="$item->is_active ? 'active' : 'inactive'" /></td>
                            <td class="text-end">
                                <x-row-actions :show="route('items.show', $item)" :edit="route('items.edit', $item)" :delete="route('items.destroy', $item)">
                                    <x-toggle-active-button :action="route('items.toggle-active', $item)" :active="$item->is_active" :name="$item->name" />
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="11"
                                       :message="request()->hasAny(['q', 'status']) ? 'Barang tidak ditemukan.' : 'Belum ada barang.'"
                                       :action-url="request()->hasAny(['q', 'status']) ? null : route('items.create')" action-label="Tambah barang" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$items" />
    </div>
@endsection
