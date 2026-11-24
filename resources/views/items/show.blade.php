@extends('layouts.app')

@section('title', $item->name)

@section('content')
    @php
        $status = $item->stockStatus();
        $badge = match ($status) {
            'Habis' => 'text-bg-danger',
            'Menipis' => 'text-bg-warning',
            default => 'text-bg-success',
        };
    @endphp

    <x-page-header :title="$item->name" :subtitle="$item->code">
        <a href="{{ route('items.index') }}" class="btn btn-outline-secondary">Kembali</a>
        <a href="{{ route('items.edit', $item) }}" class="btn btn-primary">
            <i class="bi bi-pencil me-1"></i>Ubah
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-3">
                    @if ($item->image_path)
                        <img src="{{ asset('storage/' . $item->image_path) }}" alt="{{ $item->name }}" class="img-fluid rounded border">
                    @else
                        <div class="bg-body-tertiary rounded text-secondary text-center py-5">
                            <i class="bi bi-image fs-1"></i>
                            <div class="small">Tidak ada gambar</div>
                        </div>
                    @endif
                </div>

                <div class="col-md-9">
                    <table class="table table-sm mb-0">
                        <tr><th class="text-muted fw-normal w-25">Kategori</th><td>{{ $item->category->name }}</td></tr>
                        <tr><th class="text-muted fw-normal">Supplier utama</th><td>{{ $item->supplier->name ?? '-' }}</td></tr>
                        <tr><th class="text-muted fw-normal">Stok</th><td>{{ number_format($item->stock, 2, ',', '.') }} {{ $item->unit }} <span class="badge {{ $badge }} ms-1">{{ $status }}</span></td></tr>
                        <tr><th class="text-muted fw-normal">Stok minimum</th><td>{{ number_format($item->min_stock, 2, ',', '.') }} {{ $item->unit }}</td></tr>
                        <tr><th class="text-muted fw-normal">Harga beli terakhir</th><td>Rp {{ number_format($item->buy_price, 0, ',', '.') }}</td></tr>
                        <tr><th class="text-muted fw-normal">HPP rata-rata</th><td>Rp {{ number_format($item->avg_cost, 0, ',', '.') }}</td></tr>
                        <tr><th class="text-muted fw-normal">Harga jual</th><td>Rp {{ number_format($item->sell_price, 0, ',', '.') }}</td></tr>
                    </table>
                </div>
            </div>
        </div>
    </div>

    {{-- Kartu stok dan filternya ditambahkan Gilbert di bawah ini (koordinasi dengan Williams). --}}
@endsection
