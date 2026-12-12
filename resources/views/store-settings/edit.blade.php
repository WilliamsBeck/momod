@extends('layouts.app')

@section('title', 'Identitas Toko')

@section('content')
    <x-page-header title="Identitas Toko" subtitle="Identitas tampil di sidebar, halaman login, struk penjualan, dan kop PDF laporan" />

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

                        {{-- Dipakai ReorderPointCalculator: stok minimum = rata-rata terjual per hari x (lama tunggu + pengaman) --}}
                        <h2 class="h6 mt-4 mb-1">Stok minimum otomatis</h2>
                        <p class="text-muted small mb-3">Untuk barang dengan mode Otomatis di halaman Stok Barang: stok minimum = rata-rata terjual per hari × (lama tunggu + stok pengaman).</p>

                        <div class="row align-items-end">
                            <div class="col-sm-6">
                                <x-input name="lead_time_days" label="Lama tunggu barang dari supplier (hari)" type="number"
                                         :value="$store->lead_time_days" required min="1" max="90" step="1" />
                            </div>
                            <div class="col-sm-6">
                                <x-input name="safety_days" label="Stok pengaman (hari)" type="number"
                                         :value="$store->safety_days" required min="0" max="60" step="1" />
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
