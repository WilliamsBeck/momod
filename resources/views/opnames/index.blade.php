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
                            <td class="text-nowrap">{{ Format::tanggalJam($opname->created_at) }}</td>
                            <td>{{ $opname->category->name ?? 'Semua barang' }}</td>
                            <td class="text-end">{{ $opname->items_count }}</td>
                            <td><x-status-badge :status="$opname->status" /></td>
                            <td>{{ $opname->user->name }}</td>
                            <td class="text-end">
                                <x-row-actions :show="route('opnames.show', $opname)" />
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="7" message="Belum ada stock opname." :action-url="route('opnames.create')" action-label="Mulai opname" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$opnames" />
    </div>
@endsection
