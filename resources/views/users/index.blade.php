@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <x-page-header title="Pengguna" subtitle="Akun yang bisa masuk ke MOMOD" :create-url="route('users.create')" />

    <div class="card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span>Daftar pengguna</span>
            <form method="GET" action="{{ route('users.index') }}" class="d-flex gap-2">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama atau username">
                <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
            </form>
        </div>

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Username</th>
                        <th>Email</th>
                        <th>Peran</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($users as $user)
                        <tr>
                            <td class="fw-semibold">
                                {{ $user->name }}
                                @if ($user->id === auth()->id())
                                    <span class="text-muted fw-normal">(Anda)</span>
                                @endif
                            </td>
                            <td class="text-nowrap">{{ $user->username }}</td>
                            <td class="text-muted">{{ $user->email ?? '-' }}</td>
                            <td>
                                @if ($user->role === 'master')
                                    <span class="badge text-bg-primary">Master</span>
                                @elseif ($user->role === 'admin')
                                    <span class="badge text-bg-secondary">Admin</span>
                                @else
                                    <span class="badge text-bg-light border">{{ ucfirst($user->role) }}</span>
                                @endif
                            </td>
                            <td>
                                @if ($user->is_active)
                                    <span class="badge text-bg-success">Aktif</span>
                                @else
                                    <span class="badge text-bg-secondary">Nonaktif</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('users.edit', $user) }}" class="btn btn-sm btn-outline-secondary" title="Ubah"><i class="bi bi-pencil"></i></a>
                                @if ($user->id !== auth()->id())
                                    <x-delete-button :action="route('users.destroy', $user)" label="" />
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">
                                {{ request('q') ? 'Pengguna tidak ditemukan.' : 'Belum ada pengguna.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($users->hasPages())
            <div class="card-body border-top">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
