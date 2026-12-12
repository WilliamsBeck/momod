@extends('layouts.app')

@section('title', 'Notifikasi')

@section('content')
    <x-page-header title="Notifikasi" subtitle="Peringatan stok menipis dan habis">
        @if ($unreadCount > 0)
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary">
                    <i class="bi bi-check2-all me-1"></i>Tandai semua dibaca
                </button>
            </form>
        @endif
    </x-page-header>

    <div class="card">
        <div class="card-header">
            <div class="btn-group" role="group" aria-label="Filter notifikasi">
                <a href="{{ route('notifications.index') }}"
                   class="btn btn-sm {{ $filter === 'all' ? 'btn-primary' : 'btn-outline-primary' }}">Semua</a>
                <a href="{{ route('notifications.index', ['filter' => 'unread']) }}"
                   class="btn btn-sm {{ $filter === 'unread' ? 'btn-primary' : 'btn-outline-primary' }}">Belum dibaca ({{ $unreadCount }})</a>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>Level</th>
                        <th>Pesan</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notifications as $notification)
                        <tr class="{{ $notification->read_at ? 'text-muted' : '' }}">
                            <td class="text-nowrap">
                                {{ Format::tanggalJam($notification->created_at) }}
                                <div class="small text-muted">{{ $notification->created_at->diffForHumans() }}</div>
                            </td>
                            <td><x-status-badge :status="($notification->data['level'] ?? '') === 'habis' ? 'habis' : 'menipis'" /></td>
                            <td>
                                <span class="{{ $notification->read_at ? '' : 'fw-semibold' }}">{{ $notification->data['message'] ?? '' }}</span>
                                <div class="small text-muted">{{ $notification->data['item_code'] ?? '' }}</div>
                            </td>
                            <td><x-status-badge :status="$notification->read_at ? 'read' : 'unread'" /></td>
                            <td class="text-end">
                                {{-- Tandai dibaca lalu buka kartu stok barangnya --}}
                                <form method="POST" action="{{ route('notifications.read', $notification->id) }}" class="d-inline-flex">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-secondary btn-icon-sm" data-bs-toggle="tooltip" title="Buka kartu stok" aria-label="Buka kartu stok">
                                        <i class="bi bi-journal-text"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="5" icon="bell"
                                       :message="$filter === 'unread' ? 'Tidak ada notifikasi yang belum dibaca.' : 'Belum ada notifikasi.'" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$notifications" />
    </div>
@endsection
