@extends('layouts.app')

@section('title', 'Tambah Penyesuaian Stok')

@section('content')
    <x-page-header title="Tambah penyesuaian stok" />

    <div class="row">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <form method="POST" action="{{ route('adjustments.store') }}" enctype="multipart/form-data">
                        @csrf

                        <div class="mb-3">
                            <label for="adjustment_reason_id" class="form-label">Alasan</label>
                            <select id="adjustment_reason_id" name="adjustment_reason_id" class="form-select @error('adjustment_reason_id') is-invalid @enderror" required>
                                <option value="">Pilih alasan</option>
                                @foreach ($reasons as $reason)
                                    <option value="{{ $reason->id }}" @selected(old('adjustment_reason_id') == $reason->id)>
                                        {{ $reason->name }} ({{ $reason->direction === 'in' ? 'menambah stok' : 'mengurangi stok' }})
                                    </option>
                                @endforeach
                            </select>
                            @error('adjustment_reason_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="note" class="form-label">Catatan</label>
                            <textarea id="note" name="note" rows="3" class="form-control @error('note') is-invalid @enderror" required>{{ old('note') }}</textarea>
                            @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="evidence_image" class="form-label">Foto bukti (opsional)</label>
                            <input type="file" id="evidence_image" name="evidence_image" accept="image/*" class="form-control @error('evidence_image') is-invalid @enderror">
                            @error('evidence_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Format gambar, maksimal 2 MB.</div>
                        </div>

                        <h6 class="mt-4">Barang</h6>

                        @php($lineErrors = collect($errors->get('lines.*'))->flatten()->unique())
                        @if ($errors->has('lines') || $lineErrors->isNotEmpty())
                            <div class="alert alert-danger py-2">
                                @foreach ($errors->get('lines') as $message)
                                    <div>{{ $message }}</div>
                                @endforeach
                                @foreach ($lineErrors as $message)
                                    <div>{{ $message }}</div>
                                @endforeach
                            </div>
                        @endif

                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>Barang</th>
                                        <th class="text-end" style="width: 180px;">Jumlah</th>
                                        <th style="width: 50px;"></th>
                                    </tr>
                                </thead>
                                <tbody id="lines-body"></tbody>
                            </table>
                        </div>

                        <button type="button" id="add-line" class="btn btn-sm btn-outline-secondary mb-1">
                            <i class="bi bi-plus-lg me-1"></i>Tambah barang
                        </button>
                        <div class="form-text mb-4">Jumlah memakai satuan barang. Pengurangan tidak boleh melebihi stok.</div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">Simpan</button>
                            <a href="{{ route('adjustments.index') }}" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Contoh satu baris barang. Disalin oleh JavaScript setiap kali tombol Tambah barang ditekan --}}
    <template id="line-template">
        <tr>
            <td>
                <select class="form-select" data-field="item_id" required>
                    <option value="">Pilih barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}">{{ $item->code }} - {{ $item->name }} (stok {{ number_format($item->stock, 2, ',', '.') }} {{ $item->unit }})</option>
                    @endforeach
                </select>
            </td>
            <td>
                <input type="number" class="form-control text-end" data-field="quantity" step="0.01" min="0.01" required>
            </td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-secondary" data-remove title="Hapus baris"><i class="bi bi-x-lg"></i></button>
            </td>
        </tr>
    </template>

    <script>
        (function () {
            const body = document.getElementById('lines-body');
            const template = document.getElementById('line-template');
            const oldLines = Object.values(@json(old('lines', [])));
            let index = 0;

            function addRow(line) {
                const row = template.content.firstElementChild.cloneNode(true);
                const select = row.querySelector('[data-field="item_id"]');
                const quantity = row.querySelector('[data-field="quantity"]');

                select.name = 'lines[' + index + '][item_id]';
                quantity.name = 'lines[' + index + '][quantity]';

                if (line) {
                    select.value = line.item_id || '';
                    quantity.value = line.quantity || '';
                }

                index++;
                body.appendChild(row);
            }

            document.getElementById('add-line').addEventListener('click', function () {
                addRow();
            });

            body.addEventListener('click', function (event) {
                const button = event.target.closest('[data-remove]');
                // Minimal satu baris harus tersisa
                if (button && body.children.length > 1) {
                    button.closest('tr').remove();
                }
            });

            if (oldLines.length > 0) {
                oldLines.forEach(function (line) { addRow(line); });
            } else {
                addRow();
            }
        })();
    </script>
@endsection
