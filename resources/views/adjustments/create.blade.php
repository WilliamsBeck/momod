@extends('layouts.app')

@section('title', 'Tambah Penyesuaian Stok')

@section('content')
    <x-page-header title="Tambah penyesuaian stok" subtitle="Setiap baris punya alasan sendiri, arah stok mengikuti alasannya"
                   :breadcrumb="['Penyesuaian Stok' => route('adjustments.index'), 'Tambah' => null]" />

    <form method="POST" action="{{ route('adjustments.store') }}" enctype="multipart/form-data">
        @csrf

        {{-- Bagian atas: data dokumen --}}
        <div class="card mb-3">
            <div class="card-header">
                Informasi penyesuaian
                <span class="card-subtitle">Tanggal, catatan, dan foto bukti</span>
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label for="adjustment_date" class="form-label required">Tanggal</label>
                        <input type="date" id="adjustment_date" name="adjustment_date" max="{{ now()->toDateString() }}" required
                               value="{{ old('adjustment_date', now()->toDateString()) }}"
                               class="form-control @error('adjustment_date') is-invalid @enderror">
                        @error('adjustment_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label for="note" class="form-label required">Catatan</label>
                        <textarea id="note" name="note" rows="1" class="form-control @error('note') is-invalid @enderror" required
                                  placeholder="Contoh: hasil cek gudang pagi">{{ old('note') }}</textarea>
                        @error('note')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-4">
                        <label for="evidence_image" class="form-label">Foto bukti</label>
                        <input type="file" id="evidence_image" name="evidence_image" accept="image/*" class="form-control @error('evidence_image') is-invalid @enderror">
                        <div class="form-text">Opsional, format gambar, maksimal 2 MB.</div>
                        @error('evidence_image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- Tabel baris barang --}}
        <div class="card mb-3">
            <div class="card-header">Barang</div>

            @php($lineErrors = collect($errors->get('lines.*'))->flatten()->unique())
            @if ($errors->has('lines') || $lineErrors->isNotEmpty())
                <div class="alert alert-danger py-2 m-3 mb-0">
                    @foreach ($errors->get('lines') as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                    @foreach ($lineErrors as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                </div>
            @endif

            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="min-width: 220px;">Barang</th>
                            <th style="min-width: 170px;">Alasan</th>
                            <th>Arah</th>
                            <th class="text-end">Stok saat ini</th>
                            <th class="text-end" style="width: 130px;">Jumlah</th>
                            <th class="text-end">Stok setelah</th>
                            <th style="width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody id="lines-body"></tbody>
                </table>
            </div>

            <div class="card-body border-top">
                <button type="button" id="add-line" class="btn btn-sm btn-outline-secondary">
                    <i class="bi bi-plus-lg me-1"></i>Tambah baris
                </button>
                <div class="form-text">Satu barang boleh dipakai di beberapa baris dengan alasan berbeda. Pengurangan tidak boleh melebihi stok.</div>
            </div>
        </div>

        <x-form-actions :cancel-url="route('adjustments.index')" submit-label="Simpan penyesuaian" />
    </form>

    {{-- Contoh satu baris. Disalin oleh JavaScript setiap kali tombol Tambah baris ditekan --}}
    <template id="line-template">
        <tr>
            <td>
                <select class="form-select form-select-sm" data-field="item_id" required>
                    <option value="">Pilih barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" data-stock="{{ (float) $item->stock }}" data-unit="{{ $item->unit }}">
                            {{ $item->code }} - {{ $item->name }}
                        </option>
                    @endforeach
                </select>
            </td>
            <td>
                <select class="form-select form-select-sm" data-field="adjustment_reason_id" required>
                    <option value="">Pilih alasan</option>
                    @foreach ($reasons as $reason)
                        <option value="{{ $reason->id }}" data-direction="{{ $reason->direction }}">{{ $reason->name }}</option>
                    @endforeach
                </select>
            </td>
            <td class="text-nowrap" data-direction>-</td>
            <td class="text-end text-nowrap" data-current>-</td>
            <td>
                <input type="number" class="form-control form-control-sm text-end" data-field="quantity" step="0.01" min="0.01" required>
            </td>
            <td class="text-end text-nowrap" data-after>-</td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-danger" data-remove title="Hapus baris"><i class="bi bi-x-lg"></i></button>
            </td>
        </tr>
    </template>

    <script>
        (function () {
            const body = document.getElementById('lines-body');
            const template = document.getElementById('line-template');
            const oldLines = Object.values(@json(old('lines', [])));
            let index = 0;

            // 12.5 -> "12,5"
            function number(value) {
                return value.toLocaleString('id-ID', { maximumFractionDigits: 2 });
            }

            // Hitung ulang arah, stok saat ini, dan stok setelah di setiap baris.
            // Stok dihitung berjalan per barang: baris kedua untuk barang yang sama mulai dari stok setelah baris pertama.
            function refresh() {
                const running = {};

                body.querySelectorAll('tr').forEach(function (row) {
                    const itemOption = row.querySelector('[data-field="item_id"]').selectedOptions[0];
                    const reasonOption = row.querySelector('[data-field="adjustment_reason_id"]').selectedOptions[0];
                    const quantityInput = row.querySelector('[data-field="quantity"]');
                    const directionCell = row.querySelector('[data-direction]');
                    const currentCell = row.querySelector('[data-current]');
                    const afterCell = row.querySelector('[data-after]');

                    const itemId = itemOption ? itemOption.value : '';
                    const direction = reasonOption ? reasonOption.dataset.direction : undefined;

                    // Badge arah otomatis dari alasan yang dipilih
                    if (direction === 'in') {
                        directionCell.innerHTML = '<span class="badge status-badge bg-success-subtle text-success-emphasis">Tambah</span>';
                    } else if (direction === 'out') {
                        directionCell.innerHTML = '<span class="badge status-badge bg-danger-subtle text-danger-emphasis">Kurang</span>';
                    } else {
                        directionCell.textContent = '-';
                    }

                    if (!itemId) {
                        currentCell.textContent = '-';
                        afterCell.textContent = '-';
                        quantityInput.classList.remove('is-invalid');
                        return;
                    }

                    const unit = itemOption.dataset.unit;
                    const current = itemId in running ? running[itemId] : parseFloat(itemOption.dataset.stock);
                    currentCell.textContent = number(current) + ' ' + unit;

                    const quantity = parseFloat(quantityInput.value) || 0;
                    let after = current;
                    if (direction === 'in') after = current + quantity;
                    if (direction === 'out') after = current - quantity;

                    running[itemId] = after;
                    afterCell.textContent = number(after) + ' ' + unit;
                    afterCell.classList.toggle('text-danger', after < 0);
                    quantityInput.classList.toggle('is-invalid', after < 0);
                });
            }

            function addRow(line) {
                const row = template.content.firstElementChild.cloneNode(true);
                const item = row.querySelector('[data-field="item_id"]');
                const reason = row.querySelector('[data-field="adjustment_reason_id"]');
                const quantity = row.querySelector('[data-field="quantity"]');

                item.name = 'lines[' + index + '][item_id]';
                reason.name = 'lines[' + index + '][adjustment_reason_id]';
                quantity.name = 'lines[' + index + '][quantity]';

                if (line) {
                    item.value = line.item_id || '';
                    reason.value = line.adjustment_reason_id || '';
                    quantity.value = line.quantity || '';
                }

                index++;
                body.appendChild(row);
            }

            document.getElementById('add-line').addEventListener('click', function () {
                addRow();
                refresh();
            });

            body.addEventListener('click', function (event) {
                const button = event.target.closest('[data-remove]');
                // Minimal satu baris harus tersisa
                if (button && body.children.length > 1) {
                    button.closest('tr').remove();
                    refresh();
                }
            });

            body.addEventListener('input', refresh);
            body.addEventListener('change', refresh);

            if (oldLines.length > 0) {
                oldLines.forEach(function (line) { addRow(line); });
            } else {
                addRow();
            }
            refresh();
        })();
    </script>
@endsection
