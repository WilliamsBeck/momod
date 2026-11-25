@extends('layouts.app')

@section('title', 'Akses Ditolak')

@section('content')
    <div class="card">
        <div class="card-body text-center py-5">
            <i class="bi bi-shield-lock fs-1 text-danger"></i>
            <h1 class="h4 mt-3 mb-2">Akses ditolak</h1>
            <p class="text-muted mb-4">Halaman ini hanya untuk pengguna dengan hak akses tertentu.</p>
            <a href="{{ url('/') }}" class="btn btn-primary">Kembali ke beranda</a>
        </div>
    </div>
@endsection
