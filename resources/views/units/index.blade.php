@extends('layouts.app')

@section('title', 'Kelola Satuan')

@section('content')
    <x-page-header title="Kelola Satuan" subtitle="Pilihan satuan di form barang" :create-url="route('units.create')">
        <a href="{{ route('items.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Barang
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Daftar satuan</span>
            <form method="GET" action="{{ route('units.index') }}" class="d-flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama satuan">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th class="text-end">Jumlah barang</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($units as $unit)
                        <tr>
                            <td class="fw-semibold">{{ $unit->name }}</td>
                            <td class="text-end">{{ $unit->items_count }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('units.edit', $unit) }}" class="btn btn-sm btn-outline-secondary" title="Ubah"><i class="bi bi-pencil"></i></a>
                                <x-delete-button :action="route('units.destroy', $unit)" label="" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-muted py-4">
                                {{ request('q') ? 'Satuan tidak ditemukan.' : 'Belum ada satuan.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($units->hasPages())
            <div class="card-body border-top">
                {{ $units->links() }}
            </div>
        @endif
    </div>
@endsection
