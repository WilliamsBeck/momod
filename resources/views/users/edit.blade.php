@extends('layouts.app')

@section('title', 'Ubah Pengguna')

@section('content')
    <x-page-header title="Ubah pengguna" :breadcrumb="['Pengguna' => route('users.index'), 'Ubah' => null]" />

    <form method="POST" action="{{ route('users.update', $user) }}" class="form-page">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-body">
                @include('users._form')
            </div>
            <div class="card-footer">
                <x-form-actions :cancel-url="route('users.index')" :delete-form="$user->id !== auth()->id() ? 'delete-form' : null" />
            </div>
        </div>
    </form>

    {{-- Form hapus di luar form ubah; tombolnya ada di x-form-actions. Akun sendiri tidak bisa dihapus. --}}
    @if ($user->id !== auth()->id())
        <x-delete-form :action="route('users.destroy', $user)" message="Hapus pengguna ini?" />
    @endif
@endsection
