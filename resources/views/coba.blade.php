{{-- Halaman contoh untuk mengecek layout dan komponen. Hapus kalau sudah tidak dipakai. --}}
@extends('layouts.app')

@section('title', 'Contoh Halaman')

@section('content')
    <x-page-header title="Kategori" subtitle="Kelompok barang di toko" :create-url="url('categories/create')" />

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="stat-label">Total barang</div>
                <div class="stat-value">128</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="stat-label">Penjualan hari ini</div>
                <div class="stat-value">Rp 4.250.000</div>
            </div></div>
        </div>
        <div class="col-md-4">
            <div class="card"><div class="card-body">
                <div class="stat-label">Stok menipis</div>
                <div class="stat-value text-danger">6</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Daftar kategori</span>
                    <form class="d-flex" method="GET">
                        <input type="search" name="search" class="form-control form-control-sm" placeholder="Cari kategori...">
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr><th>Nama</th><th>Keterangan</th><th class="text-end">Jumlah barang</th><th class="text-end">Aksi</th></tr>
                        </thead>
                        <tbody>
                            @foreach ([['Semen & Pasir', 'Semen, pasir, mortar', 14], ['Besi & Baja', 'Besi beton, wiremesh', 22], ['Cat & Pelapis', 'Cat tembok, plamir', 31]] as $row)
                                <tr>
                                    <td class="fw-semibold">{{ $row[0] }}</td>
                                    <td class="text-muted">{{ $row[1] }}</td>
                                    <td class="text-end">{{ $row[2] }}</td>
                                    <td class="text-end">
                                        <a href="#" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                                        <x-delete-button action="#" label="" />
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card">
                <div class="card-header">Tambah kategori</div>
                <div class="card-body">
                    <form>
                        <x-input name="name" label="Nama kategori" placeholder="Misalnya Pipa & Sambungan" />
                        <x-input name="description" label="Keterangan" />
                        <button type="button" class="btn btn-primary w-100">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
