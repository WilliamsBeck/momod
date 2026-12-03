@extends('layouts.app')

@section('title', 'Tambah Satuan')

@section('content')
    <x-page-header title="Tambah satuan" />

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('units.store') }}">
                        @csrf
                        @include('units._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
