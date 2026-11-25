@extends('layouts.app')

@section('title', 'Tambah Barang')

@section('content')
    <x-page-header title="Tambah barang" subtitle="Kode barang dibuat otomatis. Stok awal 0, bertambah lewat pembelian." />

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    {{-- enctype wajib ada supaya file gambar ikut terkirim --}}
                    <form method="POST" action="{{ route('items.store') }}" enctype="multipart/form-data">
                        @csrf
                        @include('items._form')
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
