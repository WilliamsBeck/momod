@extends('layouts.app')

@section('title', 'Mulai Stock Opname')

@section('content')
    <x-page-header title="Mulai stock opname" subtitle="Stok sistem setiap barang dicatat saat draft dibuat."
                   :breadcrumb="['Stock Opname' => route('opnames.index'), 'Mulai' => null]" />

    <form method="POST" action="{{ route('opnames.store') }}" class="form-page">
        @csrf
        <div class="card">
            <div class="card-body">
                <div class="mb-3">
                    <label for="category_id" class="form-label">Barang yang dihitung</label>
                    <select name="category_id" id="category_id" class="form-select @error('category_id') is-invalid @enderror">
                        <option value="">Semua barang</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(old('category_id') == $category->id)>Kategori {{ $category->name }}</option>
                        @endforeach
                    </select>
                    <div class="form-text">Pilih satu kategori kalau hanya sebagian barang yang dihitung hari ini.</div>
                    @error('category_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="mb-3">
                    <label for="note" class="form-label">Catatan</label>
                    <textarea name="note" id="note" rows="2" class="form-control @error('note') is-invalid @enderror">{{ old('note') }}</textarea>
                    @error('note')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>
            <div class="card-footer">
                <x-form-actions :cancel-url="route('opnames.index')" submit-label="Buat draft" />
            </div>
        </div>
    </form>
@endsection
