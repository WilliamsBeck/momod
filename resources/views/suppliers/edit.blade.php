@extends('layouts.app')

@section('title', 'Ubah Supplier')

@section('content')
    <x-page-header title="Ubah supplier" />

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('suppliers.update', $supplier) }}">
                        @csrf
                        @method('PUT')
                        @include('suppliers._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
