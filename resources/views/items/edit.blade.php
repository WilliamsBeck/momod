@extends('layouts.app')

@section('title', 'Ubah Barang')

@section('content')
    <x-page-header title="Ubah barang" :subtitle="$item->code" />

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('items.update', $item) }}" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')
                        @include('items._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
