@extends('layouts.app')

@section('title', 'Kelola Satuan')

@section('content')
    <x-page-header title="Kelola Satuan" subtitle="Pilihan satuan di form barang"
                   :breadcrumb="['Barang' => route('items.index'), 'Kelola Satuan' => null]" :create-url="route('units.create')">
        <a href="{{ route('items.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Barang
        </a>
    </x-page-header>

    <x-filter-bar :action="route('units.index')">
        <div class="col-sm-8 col-lg-4">
            <label for="q" class="form-label">Pencarian</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama satuan" autofocus>
        </div>
    </x-filter-bar>

    <div class="card">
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
                            <td class="text-end">
                                <x-row-actions :edit="route('units.edit', $unit)" :delete="route('units.destroy', $unit)" />
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="3"
                                       :message="request('q') ? 'Satuan tidak ditemukan.' : 'Belum ada satuan.'"
                                       :action-url="request('q') ? null : route('units.create')" action-label="Tambah satuan" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$units" />
    </div>
@endsection
