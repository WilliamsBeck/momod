@extends('layouts.app')

@section('title', 'Tambah Pengguna')

@section('content')
    <x-page-header title="Tambah pengguna" :breadcrumb="['Pengguna' => route('users.index'), 'Tambah' => null]" />

    <form method="POST" action="{{ route('users.store') }}" class="form-page">
        @csrf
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
