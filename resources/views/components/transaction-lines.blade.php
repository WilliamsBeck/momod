{{--
    Tabel baris barang untuk form transaksi (pembelian, POS, penyesuaian).
    Contoh: <x-transaction-lines :items="$items" />                         (harga awal = harga beli)
            <x-transaction-lines :items="$items" price-field="sell_price" /> (harga awal = harga jual)
            <x-transaction-lines :items="$items" supplier-select="#supplier_id" />
                (barang yang bisa dipilih hanya yang dipasok supplier di <select id="supplier_id">, dipakai di Pembelian.
                 $items harus dimuat dengan suppliers, contoh: Item::with('suppliers')->get())

    Nama input yang dikirim: lines[i][item_id], lines[i][quantity], lines[i][price].
    Setelah validasi gagal, baris yang sudah diisi muncul lagi dari old('lines').
--}}
@props(['items', 'priceField' => 'buy_price', 'supplierSelect' => null])

@php
    // Baris awal: isian lama (kalau validasi gagal) atau satu baris kosong
    $lines = old('lines', [['item_id' => '', 'quantity' => '', 'price' => '']]);
    $nextIndex = count($lines) ? max(array_keys($lines)) + 1 : 0;
@endphp

<div class="card" data-transaction-lines data-next-index="{{ $nextIndex }}" data-supplier-select="{{ $supplierSelect }}">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span>Barang</span>
        <button type="button" class="btn btn-sm btn-outline-primary" data-add-line>
            <i class="bi bi-plus-lg me-1"></i>Tambah baris
        </button>
    </div>

    {{-- Error umum, misalnya belum ada barang sama sekali --}}
    @error('lines')
        <div class="alert alert-danger m-3 mb-0">{{ $message }}</div>
    @enderror

    <div class="table-responsive">
        <table class="table mb-0">
            <thead>
                <tr>
                    <th>Barang</th>
                    <th class="text-nowrap">Jumlah</th>
                    <th class="text-nowrap">Harga satuan (Rp)</th>
                    <th class="text-end">Subtotal</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($lines as $i => $line)
                    <tr data-line>
                        <td class="line-item">
                            <select name="lines[{{ $i }}][item_id]" class="form-select form-select-sm @error("lines.$i.item_id") is-invalid @enderror" data-item required>
                                <option value="">Pilih barang</option>
                                @foreach ($items as $item)
                                    <option value="{{ $item->id }}" data-price="{{ $item->{$priceField} }}" data-unit="{{ $item->unit }}" @if ($supplierSelect) data-suppliers="{{ $item->suppliers->pluck('id')->implode(',') }}" @endif
                                        @selected((string) ($line['item_id'] ?? '') === (string) $item->id)>{{ $item->code }} - {{ $item->name }}</option>
                                @endforeach
                            </select>
                            @error("lines.$i.item_id")
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </td>
                        <td class="line-qty">
                            <div class="input-group input-group-sm has-validation">
                                <input type="number" name="lines[{{ $i }}][quantity]" value="{{ $line['quantity'] ?? '' }}" step="0.01" min="0.01"
                                       class="form-control @error("lines.$i.quantity") is-invalid @enderror" data-qty required>
                                <span class="input-group-text" data-line-unit>-</span>
                                @error("lines.$i.quantity")
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </td>
                        <td class="line-price">
                            <input type="number" name="lines[{{ $i }}][price]" value="{{ $line['price'] ?? '' }}" step="0.01" min="0"
                                   class="form-control form-control-sm @error("lines.$i.price") is-invalid @enderror" data-line-price required>
                            @error("lines.$i.price")
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </td>
                        <td class="text-end text-nowrap" data-subtotal>Rp 0</td>
                        <td class="text-end">
                            <button type="button" class="btn btn-sm btn-outline-danger" data-remove-line title="Hapus baris"><i class="bi bi-x-lg"></i></button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3" class="text-end">Total</th>
                    <th class="text-end text-nowrap" data-total>Rp 0</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>

    {{-- Cetakan baris baru. __INDEX__ diganti nomor urut oleh JavaScript saat "Tambah baris" diklik. --}}
    <template data-line-template>
        <tr data-line>
            <td class="line-item">
                <select name="lines[__INDEX__][item_id]" class="form-select form-select-sm" data-item required>
                    <option value="">Pilih barang</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" data-price="{{ $item->{$priceField} }}" data-unit="{{ $item->unit }}" @if ($supplierSelect) data-suppliers="{{ $item->suppliers->pluck('id')->implode(',') }}" @endif>{{ $item->code }} - {{ $item->name }}</option>
                    @endforeach
                </select>
            </td>
            <td class="line-qty">
                <div class="input-group input-group-sm">
                    <input type="number" name="lines[__INDEX__][quantity]" step="0.01" min="0.01" class="form-control" data-qty required>
                    <span class="input-group-text" data-line-unit>-</span>
                </div>
            </td>
            <td class="line-price">
                <input type="number" name="lines[__INDEX__][price]" step="0.01" min="0" class="form-control form-control-sm" data-line-price required>
            </td>
            <td class="text-end text-nowrap" data-subtotal>Rp 0</td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-danger" data-remove-line title="Hapus baris"><i class="bi bi-x-lg"></i></button>
            </td>
        </tr>
    </template>
</div>

{{-- @once: script ini hanya ditulis sekali walaupun komponennya dipakai lebih dari satu kali --}}
@once
    @push('scripts')
    <script>
        document.querySelectorAll('[data-transaction-lines]').forEach(function (box) {
            const body = box.querySelector('tbody');
            const template = box.querySelector('[data-line-template]');
            let nextIndex = Number(box.dataset.nextIndex);

            // 1500000 -> "Rp 1.500.000"
            function rupiah(number) {
                return 'Rp ' + number.toLocaleString('id-ID', { maximumFractionDigits: 2 });
            }

            // Hitung ulang subtotal setiap baris dan total semuanya
            function recalculate() {
                let total = 0;
                body.querySelectorAll('[data-line]').forEach(function (row) {
                    const qty = parseFloat(row.querySelector('[data-qty]').value) || 0;
                    const price = parseFloat(row.querySelector('[data-line-price]').value) || 0;
                    row.querySelector('[data-subtotal]').textContent = rupiah(qty * price);
                    total += qty * price;
                });
                box.querySelector('[data-total]').textContent = rupiah(total);
            }

            // Tampilkan satuan barang yang dipilih di samping jumlah
            function showUnit(row) {
                const option = row.querySelector('[data-item]').selectedOptions[0];
                row.querySelector('[data-line-unit]').textContent = option && option.dataset.unit ? option.dataset.unit : '-';
            }

            // Kalau prop supplier-select diisi: sembunyikan barang yang bukan milik supplier terpilih
            const supplierSelect = box.dataset.supplierSelect ? document.querySelector(box.dataset.supplierSelect) : null;

            function filterBySupplier() {
                if (! supplierSelect) {
                    return;
                }
                const supplierId = supplierSelect.value;

                body.querySelectorAll('[data-line]').forEach(function (row) {
                    const select = row.querySelector('[data-item]');

                    Array.from(select.options).forEach(function (option) {
                        if (option.value === '') {
                            option.textContent = supplierId ? 'Pilih barang' : 'Pilih supplier dulu';
                            return;
                        }
                        const allowed = supplierId !== '' && (option.dataset.suppliers || '').split(',').includes(supplierId);
                        option.hidden = ! allowed;
                        option.disabled = ! allowed;
                    });

                    // Barang yang sudah dipilih ternyata bukan milik supplier ini: kosongkan barisnya
                    if (select.selectedOptions[0] && select.selectedOptions[0].disabled) {
                        select.value = '';
                        row.querySelector('[data-line-price]').value = '';
                        showUnit(row);
                    }
                });
                recalculate();
            }

            if (supplierSelect) {
                supplierSelect.addEventListener('change', filterBySupplier);
            }

            // Barang dipilih: harga terisi otomatis dari data-price (masih bisa diubah)
            box.addEventListener('change', function (event) {
                if (event.target.matches('[data-item]')) {
                    const row = event.target.closest('[data-line]');
                    const option = event.target.selectedOptions[0];
                    row.querySelector('[data-line-price]').value = option.dataset.price || '';
                    showUnit(row);
                }
                recalculate();
            });

            // Jumlah atau harga diketik: hitung ulang
            box.addEventListener('input', recalculate);

            box.addEventListener('click', function (event) {
                // Tambah baris
                if (event.target.closest('[data-add-line]')) {
                    body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', nextIndex));
                    nextIndex++;
                    filterBySupplier();
                    recalculate();
                }

                // Hapus baris, minimal tetap ada satu baris
                const removeButton = event.target.closest('[data-remove-line]');
                if (removeButton && body.querySelectorAll('[data-line]').length > 1) {
                    removeButton.closest('[data-line]').remove();
                    recalculate();
                }
            });

            // Saat halaman dibuka (termasuk setelah validasi gagal)
            body.querySelectorAll('[data-line]').forEach(showUnit);
            filterBySupplier();
            recalculate();
        });
    </script>
    @endpush
@endonce
