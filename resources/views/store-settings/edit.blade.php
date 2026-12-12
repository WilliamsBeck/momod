@extends('layouts.app')

@section('title', 'Identitas Toko')

@section('content')
    <x-page-header title="Identitas Toko" subtitle="Tampil di sidebar, halaman login, struk penjualan, dan kop PDF laporan" />

    <div class="row">
        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('store-settings.update') }}">
                        @csrf
                        @method('PUT')

                        <x-input name="name" label="Nama toko" :value="$store->name" required maxlength="100" />

                        <div class="mb-3">
                            <label for="address" class="form-label">Alamat <span class="text-muted fw-normal">(opsional)</span></label>
                            <textarea id="address" name="address" rows="2" maxlength="255"
                                      class="form-control @error('address') is-invalid @enderror">{{ old('address', $store->address) }}</textarea>
                            @error('address')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <x-input name="phone" label="Telepon (opsional)" type="tel" :value="$store->phone" maxlength="30" />

                        <x-input name="receipt_footer" label="Penutup struk (opsional)" :value="$store->receipt_footer" maxlength="150" />
                        <div class="form-text mt-n2 mb-3">Kalimat di bagian paling bawah struk, misalnya ucapan terima kasih.</div>

                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
