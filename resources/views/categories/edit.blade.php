@extends('layouts.app')

@section('title', 'Ubah Kategori')

@section('content')
    <x-page-header title="Ubah kategori" :breadcrumb="['Kategori' => route('categories.index'), $category->name => route('categories.show', $category), 'Ubah' => null]" />

    <form method="POST" action="{{ route('categories.update', $category) }}" class="form-page">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-body">
                @include('categories._form')
            </div>
            <div class="card-footer">
                <x-form-actions :cancel-url="route('categories.index')" delete-form="delete-form" />
            </div>
        </div>
    </form>

    {{-- Form hapus harus di luar form ubah (form tidak boleh nested) --}}
    <x-delete-form :action="route('categories.destroy', $category)" message="Hapus kategori ini?" />
@endsection
