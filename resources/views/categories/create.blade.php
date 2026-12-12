@extends('layouts.app')

@section('title', 'Tambah Kategori')

@section('content')
    <x-page-header title="Tambah kategori" :breadcrumb="['Kategori' => route('categories.index'), 'Tambah' => null]" />

    <form method="POST" action="{{ route('categories.store') }}" class="form-page">
        @csrf
        <div class="card">
            <div class="card-body">
                @include('categories._form')
            </div>
            <div class="card-footer">
                <x-form-actions :cancel-url="route('categories.index')" />
            </div>
        </div>
    </form>
@endsection
