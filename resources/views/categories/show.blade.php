@extends('layouts.app')

@section('title', $category->name)

@section('content')
    <x-page-header :title="$category->name" :breadcrumb="['Kategori' => route('categories.index'), $category->name => null]">
        <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Kembali</a>
        <x-toggle-active-button :action="route('categories.toggle-active', $category)" :active="$category->is_active" :name="$category->name" :small="false" />
        <a href="{{ route('categories.edit', $category) }}" class="btn btn-primary">
            <i class="bi bi-pencil me-1"></i>Ubah
        </a>
    </x-page-header>

    <div class="card mb-3">
        <div class="card-header">Informasi kategori</div>
        <div class="card-body">
            <div class="info-grid">
                <x-info-item label="Nama">{{ $category->name }}</x-info-item>
                <x-info-item label="Status"><x-status-badge :status="$category->is_active ? 'active' : 'inactive'" /></x-info-item>
                <x-info-item label="Jumlah barang">{{ $items->total() }}</x-info-item>
                <x-info-item label="Keterangan" wide>{{ $category->description }}</x-info-item>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header">Barang di kategori ini</div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Satuan</th>
                        <th class="text-end">Harga jual</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td class="text-nowrap">{{ $item->code }}</td>
                            <td class="fw-semibold">{{ $item->name }}</td>
                            <td>{{ $item->unit }}</td>
                            <td class="text-end">{{ Format::rupiah($item->sell_price) }}</td>
                            <td class="text-end">
                                <x-row-actions :show="route('items.show', $item)" />
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="5" message="Belum ada barang di kategori ini." />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$items" />
    </div>
@endsection
