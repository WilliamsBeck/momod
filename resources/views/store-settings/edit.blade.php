@extends('layouts.app')

@section('title', 'Identitas Toko')

@section('content')
    <x-page-header title="Identitas Toko" subtitle="Tampil di sidebar, halaman login, struk penjualan, dan kop PDF laporan" />

    <form method="POST" action="{{ route('store-settings.update') }}" class="form-page">
        @csrf
        @method('PUT')

        <div class="card">
            <div class="card-body">
                <x-input name="name" label="Nama toko" :value="$store->name" required maxlength="100" />

                <div class="mb-3">
                    <label for="address" class="form-label">Alamat</label>
                    <textarea id="address" name="address" rows="2" maxlength="255"
                              class="form-control @error('address') is-invalid @enderror">{{ old('address', $store->address) }}</textarea>
                    <div class="form-text">Opsional. Tampil di struk dan kop PDF laporan.</div>
                    @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>

                <div class="row">
                    <div class="col-md-5">
                        <x-input name="phone" label="Telepon" type="tel" :value="$store->phone" maxlength="30" help="Opsional." />
                    </div>
                    <div class="col-md-7">
                        <x-input name="receipt_footer" label="Penutup struk" :value="$store->receipt_footer" maxlength="150"
                                 help="Opsional. Kalimat paling bawah struk, misalnya ucapan terima kasih." />
                    </div>
                </div>
            </div>
            <div class="card-footer">
                <x-form-actions :cancel-url="route('dashboard')" />
            </div>
        </div>
    </form>
@endsection
