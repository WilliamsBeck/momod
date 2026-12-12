@extends('layouts.app')

@section('title', 'Pembelian Baru')

@section('content')
    <x-page-header title="Pembelian baru" subtitle="Stok, harga beli terakhir, dan HPP barang diperbarui otomatis saat disimpan."
                   :breadcrumb="['Pembelian' => route('purchases.index'), 'Baru' => null]" />

    <form method="POST" action="{{ route('purchases.store') }}">
        @csrf

        <div class="card mb-3">
            <div class="card-header">
                Informasi pembelian
                <span class="card-subtitle">Supplier, nota, dan tanggal barang diterima</span>
            </div>
            <div class="card-body">
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="supplier_id" class="form-label required">Supplier</label>
                        <select name="supplier_id" id="supplier_id" class="form-select @error('supplier_id') is-invalid @enderror" required>
                            <option value="">Pilih supplier</option>
                            @foreach ($suppliers as $supplier)
                                <option value="{{ $supplier->id }}" @selected(old('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                            @endforeach
                        </select>
                        <div class="form-text">Pilihan barang di bawah mengikuti supplier ini.</div>
                        @error('supplier_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <div class="col-md-3">
                        <x-input name="supplier_invoice" label="Nomor nota supplier" maxlength="50" />
                    </div>
                    <div class="col-md-3">
                        <x-input name="purchase_date" label="Tanggal" type="date" :value="now()->format('Y-m-d')" :max="now()->format('Y-m-d')" required />
                    </div>
                </div>

                <label for="note" class="form-label">Catatan</label>
                <textarea name="note" id="note" rows="2" class="form-control @error('note') is-invalid @enderror">{{ old('note') }}</textarea>
                @error('note')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- Harga awal tiap baris = harga beli terakhir. Barang yang bisa dipilih hanya milik supplier terpilih. --}}
        <x-transaction-lines :items="$items" price-field="buy_price" supplier-select="#supplier_id" />

        <x-form-actions class="mt-3" :cancel-url="route('purchases.index')" submit-label="Simpan pembelian" />
    </form>
@endsection
