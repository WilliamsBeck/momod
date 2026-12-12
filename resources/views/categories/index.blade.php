@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
    <x-page-header title="Kategori" subtitle="Kelompok barang di toko" :create-url="route('categories.create')" />

    <x-filter-bar :action="route('categories.index')">
        <div class="col-sm-8 col-lg-4">
            <label for="q" class="form-label">Pencarian</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama kategori" autofocus>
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
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($categories as $category)
                        <tr>
                            <td class="fw-semibold">{{ $category->name }}</td>
                            <td class="text-muted">{{ $category->description ?? '-' }}</td>
                            <td class="text-end">{{ $category->items_count }}</td>
                            <td class="text-end">
                                <x-row-actions :show="route('categories.show', $category)" :edit="route('categories.edit', $category)" :delete="route('categories.destroy', $category)" />
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="4"
                                       :message="request('q') ? 'Kategori tidak ditemukan.' : 'Belum ada kategori.'"
                                       :action-url="request('q') ? null : route('categories.create')" action-label="Tambah kategori" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$categories" />
    </div>
@endsection
