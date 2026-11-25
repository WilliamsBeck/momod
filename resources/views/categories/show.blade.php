@extends('layouts.app')

@section('title', $category->name)

@section('content')
    <x-page-header :title="$category->name" :subtitle="$category->description">
        <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Kembali</a>
        <a href="{{ route('categories.edit', $category) }}" class="btn btn-primary">
            <i class="bi bi-pencil me-1"></i>Ubah
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-header">Barang di kategori ini ({{ $items->total() }})</div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Satuan</th>
                        <th class="text-end">Stok</th>
                        <th class="text-end">Harga jual</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td>{{ $item->code }}</td>
                            <td class="fw-semibold">{{ $item->name }}</td>
                            <td>{{ $item->unit }}</td>
                            <td class="text-end">{{ number_format($item->stock, 2, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">Belum ada barang di kategori ini.</td>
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
