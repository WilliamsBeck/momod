@extends('layouts.app')

@section('title', 'Tambah Alasan Penyesuaian')

@section('content')
    <x-page-header title="Tambah alasan penyesuaian" />

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('adjustment-reasons.store') }}">
                        @csrf
                        @include('adjustment-reasons._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
