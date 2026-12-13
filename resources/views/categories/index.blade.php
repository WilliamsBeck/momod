@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
    <x-page-header title="Kategori" subtitle="Kelompok barang di toko" :create-url="route('categories.create')" />

    <x-filter-bar :action="route('categories.index')">
        <div class="col-sm-8 col-lg-4">
            <label for="q" class="form-label">Pencarian</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama kategori" autofocus>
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
                        <th>Nama</th>
                        <th>Keterangan</th>
                        <th class="text-end">Jumlah barang</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="fw-semibold">{{ $category->name }}</td>
                            <td class="text-muted">{{ $category->description ?? '-' }}</td>
                            <td class="text-end">{{ $category->items_count }}</td>
                            <td><x-status-badge :status="$category->is_active ? 'active' : 'inactive'" /></td>
                            <td class="text-end">
                                <x-row-actions :show="route('categories.show', $category)" :edit="route('categories.edit', $category)" :delete="route('categories.destroy', $category)">
                                    <x-toggle-active-button :action="route('categories.toggle-active', $category)" :active="$category->is_active" :name="$category->name" />
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="5"
                                       :message="request()->hasAny(['q', 'status']) ? 'Kategori tidak ditemukan.' : 'Belum ada kategori.'"
                                       :action-url="request()->hasAny(['q', 'status']) ? null : route('categories.create')" action-label="Tambah kategori" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$categories" />
    </div>
@endsection
