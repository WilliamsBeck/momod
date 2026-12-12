@extends('layouts.app')

@section('title', 'Tambah Barang')

@section('content')
    <x-page-header title="Tambah barang" subtitle="Kode barang dibuat otomatis. Stok awal 0, bertambah lewat pembelian."
                   :breadcrumb="['Barang' => route('items.index'), 'Tambah' => null]" />

    {{-- enctype wajib ada supaya file gambar ikut terkirim --}}
    <form method="POST" action="{{ route('items.store') }}" enctype="multipart/form-data" class="form-page">
        @csrf
        @include('items._form')
        <x-form-actions :cancel-url="route('items.index')" />
    </form>
@endsection
