@extends('layouts.app')

@section('title', 'Ubah Alasan Penyesuaian')

@section('content')
    <x-page-header title="Ubah alasan penyesuaian" />

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('adjustment-reasons.update', $reason) }}">
                        @csrf
                        @method('PUT')
                        @include('adjustment-reasons._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
