@extends('layouts.app')

@section('title', 'Ubah Supplier')

@section('content')
    <x-page-header title="Ubah supplier" :breadcrumb="['Supplier' => route('suppliers.index'), $supplier->name => route('suppliers.show', $supplier), 'Ubah' => null]" />

    <form method="POST" action="{{ route('suppliers.update', $supplier) }}" class="form-page">
        @csrf
        @method('PUT')
        <div class="card">
            <div class="card-body">
                @include('suppliers._form')
            </div>
            <div class="card-footer">
                <x-form-actions :cancel-url="route('suppliers.index')" delete-form="delete-form" />
            </div>
        </div>
    </form>

    {{-- Form hapus di luar form ubah; tombolnya ada di x-form-actions --}}
    <x-delete-form :action="route('suppliers.destroy', $supplier)" message="Hapus supplier ini?" />
@endsection
