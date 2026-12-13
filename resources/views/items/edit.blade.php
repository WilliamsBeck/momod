@extends('layouts.app')

@section('title', 'Ubah Barang')

@section('content')
    <x-page-header title="Ubah barang" :subtitle="$item->code"
                   :breadcrumb="['Barang' => route('items.index'), $item->name => route('items.show', $item), 'Ubah' => null]" />

    <form method="POST" action="{{ route('items.update', $item) }}" enctype="multipart/form-data" class="form-page">
        @csrf
        @method('PUT')
        @include('items._form')
        <x-form-actions :cancel-url="route('items.index')" delete-form="delete-form" />
    </form>

    {{-- Form hapus harus di luar form ubah (form tidak boleh nested) --}}
    <x-delete-form :action="route('items.destroy', $item)" message="Hapus barang ini?" />
@endsection
