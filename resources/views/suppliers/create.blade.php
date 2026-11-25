@extends('layouts.app')

@section('title', 'Tambah Supplier')

@section('content')
    <x-page-header title="Tambah supplier" />

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('suppliers.store') }}">
                        @csrf
                        @include('suppliers._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
