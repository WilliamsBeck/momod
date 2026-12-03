@extends('layouts.app')

@section('title', 'Alasan Penyesuaian')

@section('content')
    <x-page-header title="Alasan penyesuaian" subtitle="Daftar alasan untuk penyesuaian stok">
        <a href="{{ route('adjustments.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Penyesuaian Stok
        </a>
        <a href="{{ route('adjustment-reasons.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg me-1"></i>Tambah alasan
        </a>
    </x-page-header>

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Daftar alasan</span>
            <form method="GET" action="{{ route('adjustment-reasons.index') }}" class="d-flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama alasan">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Arah stok</th>
                        <th>Kerugian</th>
                        <th class="text-end">Dipakai</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reasons as $reason)
                        <tr>
                            <td class="fw-semibold">{{ $reason->name }}</td>
                            <td>
                                @if ($reason->direction === 'in')
                                    <span class="badge text-bg-success">Menambah stok</span>
                                @else
                                    <span class="badge text-bg-danger">Mengurangi stok</span>
                                @endif
                            </td>
                            <td>{{ $reason->is_loss ? 'Dihitung sebagai kerugian' : '-' }}</td>
                            <td class="text-end">{{ $reason->stock_adjustment_items_count }} baris</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('adjustment-reasons.edit', $reason) }}" class="btn btn-sm btn-outline-secondary" title="Ubah"><i class="bi bi-pencil"></i></a>
                                <x-delete-button :action="route('adjustment-reasons.destroy', $reason)" label="" />
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">
                                {{ request('q') ? 'Alasan tidak ditemukan.' : 'Belum ada alasan penyesuaian.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reasons->hasPages())
            <div class="card-body border-top">
                {{ $reasons->links() }}
            </div>
        @endif
    </div>
@endsection
