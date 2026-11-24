@extends('layouts.app')

@section('title', 'Ubah Kategori')

@section('content')
    <x-page-header title="Ubah kategori" />

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('categories.update', $category) }}">
                        @csrf
                        @method('PUT')
                        @include('categories._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
