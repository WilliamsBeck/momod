@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
    <x-page-header title="Kategori" subtitle="Kelompok barang di toko" :create-url="route('categories.create')" />

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Daftar kategori</span>
            <form method="GET" action="{{ route('categories.index') }}" class="d-flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama kategori">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
            </form>
        </div>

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
                            <td class="text-end text-nowrap">
                                <a href="{{ route('categories.show', $category) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                                <a href="{{ route('categories.edit', $category) }}" class="btn btn-sm btn-outline-secondary" title="Ubah"><i class="bi bi-pencil"></i></a>
                                <x-delete-button :action="route('categories.destroy', $category)" label="" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-muted py-4">
                                {{ request('q') ? 'Kategori tidak ditemukan.' : 'Belum ada kategori.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($categories->hasPages())
            <div class="card-body border-top">
                {{ $categories->links() }}
            </div>
        @endif
    </div>
@endsection
