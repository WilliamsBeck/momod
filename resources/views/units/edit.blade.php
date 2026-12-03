@extends('layouts.app')

@section('title', 'Ubah Satuan')

@section('content')
    <x-page-header title="Ubah satuan" subtitle="Barang yang memakai satuan ini ikut memakai nama baru" />

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('units.update', $unit) }}">
                        @csrf
                        @method('PUT')
                        @include('units._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
