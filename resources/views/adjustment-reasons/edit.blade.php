@extends('layouts.app')

@section('title', 'Ubah Alasan Penyesuaian')

@section('content')
    <x-page-header title="Ubah alasan" :breadcrumb="['Penyesuaian Stok' => route('adjustments.index'), 'Kelola Alasan' => route('adjustment-reasons.index'), 'Ubah' => null]" />

    <form method="POST" action="{{ route('adjustment-reasons.update', $reason) }}" class="form-page">
        @csrf
        @method('PUT')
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
