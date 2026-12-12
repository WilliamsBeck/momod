@extends('layouts.app')

@section('title', 'Tambah Supplier')

@section('content')
    <x-page-header title="Tambah supplier" :breadcrumb="['Supplier' => route('suppliers.index'), 'Tambah' => null]" />

    <form method="POST" action="{{ route('suppliers.store') }}" class="form-page">
        @csrf
        <div class="card">
            <div class="card-body">
                @include('suppliers._form')
            </div>
            <div class="card-footer">
                <x-form-actions :cancel-url="route('suppliers.index')" />
            </div>
        </div>
    </form>
@endsection
