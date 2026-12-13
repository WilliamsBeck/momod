@extends('layouts.app')

@section('title', 'Pengguna')

@section('content')
    <x-page-header title="Pengguna" subtitle="Akun yang bisa masuk ke MOMOD" :create-url="route('users.create')" />

    <x-filter-bar :action="route('users.index')">
        <div class="col-sm-8 col-lg-4">
            <label for="q" class="form-label">Pencarian</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari nama atau username" autofocus>
        </div>
        <div class="col-sm-4 col-lg-2">
            <label for="status" class="form-label">Status</label>
            <select name="status" id="status" class="form-select form-select-sm">
                <option value="">Semua</option>
                <option value="active" @selected(request('status') === 'active')>Aktif</option>
                <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
            </select>
        </div>
    </x-filter-bar>

    <div class="card">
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
                            <td><x-status-badge :status="$user->role" :label="ucfirst($user->role)" /></td>
                            <td><x-status-badge :status="$user->is_active ? 'active' : 'inactive'" /></td>
                            <td class="text-end">
                                {{-- Akun sendiri tidak bisa dihapus --}}
                                <x-row-actions :edit="route('users.edit', $user)" :delete="$user->id !== auth()->id() ? route('users.destroy', $user) : null">
                                    {{-- Akun sendiri tidak bisa dinonaktifkan --}}
                                    @if ($user->id !== auth()->id())
                                        <x-toggle-active-button :action="route('users.toggle-active', $user)" :active="$user->is_active" :name="$user->name" />
                                    @endif
                                </x-row-actions>
                            </td>
                        </tr>
                    @empty
                        <x-empty-state :colspan="6" icon="people"
                                       :message="request()->hasAny(['q', 'status']) ? 'Pengguna tidak ditemukan.' : 'Belum ada pengguna.'" />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-pagination :paginator="$users" />
    </div>
@endsection
