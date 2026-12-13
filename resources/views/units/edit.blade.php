@extends('layouts.app')

@section('title', 'Ubah Satuan')

@section('content')
    <x-page-header title="Ubah satuan" subtitle="Barang yang memakai satuan ini ikut memakai nama baru" :breadcrumb="['Barang' => route('items.index'), 'Kelola Satuan' => route('units.index'), 'Ubah' => null]" />

    <form method="POST" action="{{ route('units.update', $unit) }}" class="form-page">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-body">
                @include('units._form')
            </div>
            <div class="card-footer">
                <x-form-actions :cancel-url="route('units.index')" delete-form="delete-form" />
            </div>
        </div>
    </form>

    {{-- Form hapus di luar form ubah; tombolnya ada di x-form-actions --}}
    <x-delete-form :action="route('units.destroy', $unit)" message="Hapus satuan ini?" />
@endsection
