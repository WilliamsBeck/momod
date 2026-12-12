@extends('layouts.app')

@section('title', 'Tambah Satuan')

@section('content')
    <x-page-header title="Tambah satuan" :breadcrumb="['Barang' => route('items.index'), 'Kelola Satuan' => route('units.index'), 'Tambah' => null]" />

    <form method="POST" action="{{ route('units.store') }}" class="form-page">
        @csrf
        <div class="card">
            <div class="card-body">
                @include('units._form')
            </div>
            <div class="card-footer">
                <x-form-actions :cancel-url="route('units.index')" />
            </div>
        </div>
    </form>
@endsection
