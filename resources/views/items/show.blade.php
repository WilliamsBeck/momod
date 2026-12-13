@extends('layouts.app')

@section('title', $item->name)

@section('content')
    {{-- Halaman Master Data: tanpa stok saat ini, status stok, dan HPP. Info stok ada di modul Stok (/stocks). --}}
    <x-page-header :title="$item->name" :subtitle="$item->code" :breadcrumb="['Barang' => route('items.index'), $item->name => null]">
        <a href="{{ route('items.index') }}" class="btn btn-outline-secondary">Kembali</a>
        <x-toggle-active-button :action="route('items.toggle-active', $item)" :active="$item->is_active" :name="$item->name" :small="false" />
        <a href="{{ route('items.edit', $item) }}" class="btn btn-primary">
            <i class="bi bi-pencil me-1"></i>Ubah
        </a>
    </x-page-header>

    <div class="row g-3">
        <div class="col-md-4 col-xl-3">
            <div class="card">
                <div class="card-body">
                    @if ($item->image_path)
                        <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->name }}" class="img-fluid rounded">
                    @else
                        <x-empty-state icon="image" message="Tidak ada gambar" />
                    @endif
                </div>
            </div>
        </div>

        <div class="col-md-8 col-xl-9">
            <div class="card">
                <div class="card-header">Informasi barang</div>
                <div class="card-body">
                    <div class="info-grid">
                        <x-info-item label="Kode">{{ $item->code }}</x-info-item>
                <x-info-item label="Status"><x-status-badge :status="$item->is_active ? 'active' : 'inactive'" /></x-info-item>
                        <x-info-item label="Kategori">{{ $item->category->name }}</x-info-item>
                        <x-info-item label="Satuan">{{ $item->unit }}</x-info-item>
                        <x-info-item label="Harga beli terakhir">{{ Format::rupiah($item->buy_price) }}</x-info-item>
                        <x-info-item label="Harga jual">{{ Format::rupiah($item->sell_price) }}</x-info-item>
                        <x-info-item label="Stok minimum">{{ Format::qty($item->min_stock, $item->unit) }}</x-info-item>
                        <x-info-item label="Supplier" wide>{{ $item->suppliers->pluck('name')->implode(', ') }}</x-info-item>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
