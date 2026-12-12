@extends('layouts.app')

@section('title', 'Alasan Penyesuaian')

@section('content')
    <x-page-header title="Kelola Alasan" subtitle="Daftar alasan untuk penyesuaian stok"
                   :breadcrumb="['Penyesuaian Stok' => route('adjustments.index'), 'Kelola Alasan' => null]"
                   :create-url="route('adjustment-reasons.create')">
        <a href="{{ route('adjustments.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali ke Penyesuaian
        </a>
    </x-page-header>

    <x-filter-bar :action="route('adjustment-reasons.index')">
        <div class="col-sm-8 col-lg-4">
            <label for="q" class="form-label">Pencarian</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama alasan" autofocus>
        </div>
    </x-filter-bar>

    <div class="card">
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
                                <x-status-badge :status="$reason->direction" :label="$reason->direction === 'in' ? 'Menambah stok' : 'Mengurangi stok'" />
                            </td>
                            <td class="text-muted">{{ $reason->is_loss ? 'Dihitung sebagai kerugian' : '-' }}</td>
                            <td class="text-end">{{ $reason->stock_adjustment_items_count }} baris</td>
                            <td class="text-end">
                                <x-row-actions :edit="route('adjustment-reasons.edit', $reason)" :delete="route('adjustment-reasons.destroy', $reason)" />
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="5"
                                       :message="request('q') ? 'Alasan tidak ditemukan.' : 'Belum ada alasan penyesuaian.'"
                                       :action-url="request('q') ? null : route('adjustment-reasons.create')" action-label="Tambah alasan" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$reasons" />
    </div>
@endsection
