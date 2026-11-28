@extends('layouts.app')

@section('title', 'Stock Opname')

@section('content')
    <x-page-header title="Stock Opname" subtitle="Hitung fisik barang lalu samakan stok sistem" :create-url="route('opnames.create')" create-label="Mulai opname" />

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Tanggal</th>
                        <th>Cakupan</th>
                        <th class="text-end">Jumlah barang</th>
                        <th>Status</th>
                        <th>Dibuat oleh</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($opnames as $opname)
                        <tr>
                            <td class="text-nowrap fw-semibold">{{ $opname->code }}</td>
                            <td class="text-nowrap">{{ $opname->created_at->format('d/m/Y H:i') }}</td>
                            <td>{{ $opname->category->name ?? 'Semua barang' }}</td>
                            <td class="text-end">{{ $opname->items_count }}</td>
                            <td>
                                @if ($opname->status === 'final')
                                    <span class="badge text-bg-success">Final</span>
                                @else
                                    <span class="badge text-bg-warning">Draft</span>
                                @endif
                            </td>
                            <td>{{ $opname->user->name }}</td>
                            <td class="text-end">
                                <a href="{{ route('opnames.show', $opname) }}" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="bi bi-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Belum ada stock opname.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($opnames->hasPages())
            <div class="card-body border-top">
                {{ $opnames->links() }}
            </div>
        @endif
    </div>
@endsection
