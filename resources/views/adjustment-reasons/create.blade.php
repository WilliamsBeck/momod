@extends('layouts.app')

@section('title', 'Tambah Alasan Penyesuaian')

@section('content')
    <x-page-header title="Tambah alasan" :breadcrumb="['Penyesuaian Stok' => route('adjustments.index'), 'Kelola Alasan' => route('adjustment-reasons.index'), 'Tambah' => null]" />

    <form method="POST" action="{{ route('adjustment-reasons.store') }}" class="form-page">
        @csrf
        <div class="card">
            <div class="card-body">
                @include('adjustment-reasons._form')
            </div>
            <div class="card-footer">
                <x-form-actions :cancel-url="route('adjustment-reasons.index')" />
            </div>
        </div>
    </form>
@endsection
