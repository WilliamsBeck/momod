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
                <x-form-actions :cancel-url="route('users.index')" />
            </div>
        </div>
    </form>
@endsection
