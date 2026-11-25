@extends('layouts.app')

@section('title', 'Tambah Kategori')

@section('content')
    <x-page-header title="Tambah kategori" />

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('categories.store') }}">
                        @csrf
                        @include('categories._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
