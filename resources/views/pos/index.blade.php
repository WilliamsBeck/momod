@extends('layouts.app')

@section('title', 'Penjualan (POS)')

@push('styles')
<style>
    .pos-catalog .card-body {
        max-height: calc(100vh - 230px);
        overflow-y: auto;
    }

    .product-card {
        width: 100%;
        height: 100%;
        padding: 0.85rem 0.9rem;
        text-align: left;
        background: var(--surface);
        border: 1px solid var(--border);
        border-radius: 0.75rem;
        transition: border-color 0.15s ease, box-shadow 0.15s ease, transform 0.1s ease;
    }

    .product-card:hover,
    .product-card:focus-visible {
        border-color: var(--accent);
        box-shadow: 0 0 0 3px rgba(47, 91, 211, 0.1);
        outline: 0;
    }

    .product-card:active {
        transform: scale(0.99);
    }

    .product-name {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        min-height: 2.5em;
        font-weight: 600;
        line-height: 1.25;
    }

    .product-code,
    .product-stock {
        font-size: 0.72rem;
        color: var(--muted);
    }

    .product-price {
        font-weight: 700;
        color: var(--accent);
    }

    .product-add {
        display: grid;
        place-items: center;
        flex-shrink: 0;
        width: 30px;
        height: 30px;
        color: #fff;
        background: var(--accent);
        border-radius: 50%;
    }

    .pos-cart {
        position: sticky;
        top: 80px;
    }

    .cart-empty {
        padding: 2.5rem 1rem;
        color: var(--muted);
        text-align: center;
    }

    .cart-empty i {
        display: block;
        margin-bottom: 0.35rem;
        font-size: 2rem;
        opacity: 0.45;
    }

    .cart-qty {
        min-width: 8rem;
    }

    .summary-row {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
        padding: 0.35rem 0;
    }

    .summary-row.total {
        margin-top: 0.5rem;
        padding-top: 0.75rem;
        font-size: 1.05rem;
        font-weight: 700;
        border-top: 1px dashed var(--border);
    }

    .summary-row.total .value {
        color: var(--accent);
    }

    .change-box {
        padding: 0.6rem 0.75rem;
        background: var(--accent-soft);
        border-radius: 0.5rem;
    }

    .payment-method .btn {
        flex: 1;
    }

    @media (max-width: 991.98px) {
        .pos-cart {
            position: static;
        }

        .pos-catalog .card-body {
            max-height: none;
        }
    }
</style>
@endpush

@section('content')
    @php
        // Isi ulang keranjang dari old('lines') kalau validasi gagal.
        // Harga tetap diambil dari data barang di database, bukan dari input lama.
        $oldLines = old('lines');
        $oldLines = is_array($oldLines) ? $oldLines : [];
        $catalog = $allItems->keyBy('id');

        $initialCart = collect($oldLines)
            ->map(function ($line) use ($catalog) {
                if (! is_array($line)) {
                    return null;
                }

                $itemId = $line['item_id'] ?? null;

                if (! is_scalar($itemId)) {
                    return null;
                }

                $item = $catalog->get($itemId);

                if (! $item) {
                    return null;
                }

                $quantity = $line['quantity'] ?? 1;
                $quantity = is_numeric($quantity) ? (float) $quantity : 1;

                return [
                    'id' => (string) $item->id,
                    'name' => $item->name,
                    'code' => $item->code,
                    'price' => (float) $item->sell_price,
                    'unit' => $item->unit,
                    'stock' => (float) $item->stock,
                    'qty' => $quantity,
                ];
            })
            ->filter()
            ->values()
            ->all();
    @endphp

    <x-page-header title="Penjualan (POS)" subtitle="Pilih barang, atur jumlah, lalu proses pembayaran." />

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">
                <i class="bi bi-exclamation-circle-fill me-1"></i>Transaksi belum bisa diproses:
            </div>
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if (session('sale_id'))
        <div class="alert alert-info" role="alert">
            <i class="bi bi-receipt"></i>
            <span>Transaksi terakhir tersimpan dengan ID <strong>#{{ session('sale_id') }}</strong>.</span>
            <a href="{{ route('sales.receipt', session('sale_id')) }}" target="_blank" class="ms-2">Cetak ulang struk</a>
        </div>

        {{-- Struk dimuat di bingkai tak terlihat dengan ?autoprint=1, jadi langsung dicetak
             tanpa meninggalkan halaman POS. Tanpa --kiosk-printing, dialog cetak tetap muncul. --}}
        <iframe src="{{ route('sales.receipt', session('sale_id')) }}?autoprint=1"
                width="0" height="0" class="position-absolute border-0" title="Struk untuk dicetak" aria-hidden="true"></iframe>
    @endif

    <div class="row g-4 pos-layout">
        {{-- Katalog barang --}}
        <div class="col-lg-7 col-xl-8">
            <div class="card pos-catalog">
                <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <span>Daftar barang</span>

                    <form method="GET" action="{{ route('pos.index') }}" class="d-flex gap-2">
                        <input type="search" name="q" value="{{ $q }}" class="form-control form-control-sm"
                               placeholder="Cari nama atau kode" aria-label="Cari barang" autofocus>
                        <button type="submit" class="btn btn-sm btn-primary">Terapkan</button>
                        @if ($q !== '')
                            <a href="{{ route('pos.index') }}" class="btn btn-sm btn-outline-secondary" title="Reset pencarian">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        @endif
                    </form>
                </div>

                <div class="card-body">
                    {{-- Filter kategori: disaring JavaScript tanpa reload, bisa digabung dengan pencarian di atas --}}
                    @if ($items->isNotEmpty())
                        <div class="d-flex flex-wrap gap-2 mb-3" id="category-filter" role="group" aria-label="Filter kategori">
                            <button type="button" class="btn btn-sm rounded-pill btn-primary" data-category-filter="">Semua</button>
                            @foreach ($categories as $category)
                                <button type="button" class="btn btn-sm rounded-pill btn-outline-secondary" data-category-filter="{{ $category->id }}">
                                    {{ $category->name }}
                                </button>
                            @endforeach
                        </div>
                    @endif

                    <div class="text-center text-muted py-5 d-none" id="category-empty">
                        <i class="bi bi-funnel d-block mb-2 opacity-50" style="font-size: 2rem;"></i>
                        Tidak ada barang di kategori ini{{ $q !== '' ? ' yang cocok dengan pencarian' : '' }}.
                    </div>

                    <div class="row g-3" id="product-grid">
                        @forelse ($items as $item)
                            <div class="col-6 col-md-4 col-xl-3" data-product data-category="{{ $item->category_id }}">
                                <button type="button" class="product-card" data-add-item
                                        data-id="{{ $item->id }}"
                                        data-name="{{ $item->name }}"
                                        data-code="{{ $item->code }}"
                                        data-price="{{ $item->sell_price }}"
                                        data-stock="{{ $item->stock }}"
                                        data-unit="{{ $item->unit }}">
                                    <div class="d-flex justify-content-between align-items-start gap-2">
                                        <span class="product-code">{{ $item->code }}</span>
                                        <span class="product-stock text-nowrap">
                                            {{ number_format($item->stock, 2, ',', '.') }} {{ $item->unit }}
                                        </span>
                                    </div>

                                    <div class="product-name mt-1">{{ $item->name }}</div>

                                    <div class="d-flex justify-content-between align-items-center mt-2">
                                        <span class="product-price">Rp {{ number_format($item->sell_price, 0, ',', '.') }}</span>
                                        <span class="product-add" aria-hidden="true"><i class="bi bi-plus-lg"></i></span>
                                    </div>
                                </button>
                            </div>
                        @empty
                            <div class="col-12">
                                <div class="text-center text-muted py-5">
                                    <i class="bi bi-box-seam d-block mb-2 opacity-50" style="font-size: 2rem;"></i>
                                    {{ $q !== '' ? 'Barang tidak ditemukan.' : 'Belum ada barang dengan stok tersedia.' }}
                                </div>
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        {{-- Keranjang dan pembayaran --}}
        <div class="col-lg-5 col-xl-4">
            <form method="POST" action="{{ route('pos.store') }}" id="pos-form" class="pos-cart" data-no-lock>
                @csrf

                <div class="card mb-3">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <span>Keranjang</span>
                        <span class="badge text-bg-primary" id="cart-count">0 barang</span>
                    </div>

                    <div class="cart-empty" id="cart-empty">
                        <i class="bi bi-cart3"></i>
                        Keranjang masih kosong. Klik barang di sebelah kiri untuk menambahkan.
                    </div>

                    <div class="table-responsive d-none" id="cart-table-wrapper">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Barang</th>
                                    <th>Jumlah</th>
                                    <th class="text-end">Subtotal</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="cart-body"></tbody>
                        </table>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-body">
                        <div class="summary-row">
                            <span class="text-muted">Subtotal</span>
                            <span class="fw-semibold" id="summary-subtotal">Rp 0</span>
                        </div>

                        <div class="summary-row">
                            <label for="discount" class="text-muted mb-0">Diskon</label>
                            <div class="input-group input-group-sm" style="max-width: 11rem;">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="discount" id="discount"
                                       class="form-control text-end @error('discount') is-invalid @enderror"
                                       min="0" step="0.01" value="{{ old('discount', 0) }}" required>
                            </div>
                        </div>

                        <div class="summary-row total">
                            <span>Grand total</span>
                            <span class="value" id="summary-grand-total">Rp 0</span>
                        </div>
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header">Pembayaran</div>
                    <div class="card-body">
                        <div class="btn-group w-100 payment-method" role="group" aria-label="Metode pembayaran">
                            <input type="radio" class="btn-check" name="payment_method" id="method-cash"
                                   value="cash" autocomplete="off" @checked(old('payment_method', 'cash') === 'cash')>
                            <label class="btn btn-outline-primary" for="method-cash">
                                <i class="bi bi-cash-coin me-1"></i>Tunai
                            </label>

                            <input type="radio" class="btn-check" name="payment_method" id="method-qris"
                                   value="qris" autocomplete="off" @checked(old('payment_method') === 'qris')>
                            <label class="btn btn-outline-primary" for="method-qris">QRIS</label>

                            <input type="radio" class="btn-check" name="payment_method" id="method-card"
                                   value="card" autocomplete="off" @checked(old('payment_method') === 'card')>
                            <label class="btn btn-outline-primary" for="method-card">
                                <i class="bi bi-credit-card me-1"></i>Kartu
                            </label>
                        </div>

                        <div class="mt-3" id="cash-panel">
                            <label for="paid" class="form-label">Uang diterima</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" name="paid" id="paid"
                                       class="form-control @error('paid') is-invalid @enderror"
                                       min="0" step="0.01" inputmode="numeric" value="{{ old('paid') }}">
                                <button type="button" class="btn btn-outline-secondary" id="exact-cash">Uang pas</button>
                            </div>

                            <div class="change-box d-flex justify-content-between align-items-center mt-3">
                                <span class="text-muted">Kembalian</span>
                                <span class="fw-bold fs-5" id="change-amount">Rp 0</span>
                            </div>
                        </div>

                        {{-- QRIS dan kartu: nomor referensi tidak wajib, jadi input-nya tidak ditampilkan --}}
                        <div class="mt-3 d-none text-muted small" id="non-cash-panel">
                            <i class="bi bi-info-circle me-1"></i>Pembayaran QRIS atau kartu dianggap pas, tanpa kembalian.
                        </div>

                        <div class="small mt-3" id="payment-hint"></div>
                    </div>
                </div>

                <div id="cart-hidden"></div>

                <button type="submit" class="btn btn-primary btn-lg w-100" id="checkout-btn">
                    <i class="bi bi-check2-circle me-1"></i>Bayar
                </button>
            </form>
        </div>
    </div>

    {{-- Cetakan baris keranjang. Diisi oleh JavaScript, jadi teks barang tidak disisipkan lewat innerHTML. --}}
    <template id="cart-row-template">
        <tr data-row>
            <td>
                <div class="fw-semibold" data-name></div>
                <div class="text-muted small">
                    <span data-code></span> &middot; <span data-price></span>
                </div>
            </td>
            <td>
                <div class="input-group input-group-sm cart-qty">
                    <input type="number" class="form-control" data-qty min="0.01" step="0.01" required>
                    <span class="input-group-text" data-unit></span>
                </div>
            </td>
            <td class="text-end text-nowrap" data-subtotal></td>
            <td class="text-end">
                <button type="button" class="btn btn-sm btn-outline-danger" data-remove title="Hapus barang">
                    <i class="bi bi-x-lg"></i>
                </button>
            </td>
        </tr>
    </template>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('pos-form');
        if (!form) return;

        const catalog = document.getElementById('product-grid');
        const cartBody = document.getElementById('cart-body');
        const cartHidden = document.getElementById('cart-hidden');
        const cartEmpty = document.getElementById('cart-empty');
        const cartTableWrapper = document.getElementById('cart-table-wrapper');
        const cartCount = document.getElementById('cart-count');
        const rowTemplate = document.getElementById('cart-row-template');
        const subtotalEl = document.getElementById('summary-subtotal');
        const grandTotalEl = document.getElementById('summary-grand-total');
        const discountInput = document.getElementById('discount');
        const paidInput = document.getElementById('paid');
        const changeEl = document.getElementById('change-amount');
        const cashPanel = document.getElementById('cash-panel');
        const nonCashPanel = document.getElementById('non-cash-panel');
        const checkoutBtn = document.getElementById('checkout-btn');
        const paymentHint = document.getElementById('payment-hint');
        const exactCashBtn = document.getElementById('exact-cash');
        const methodInputs = form.querySelectorAll('input[name="payment_method"]');

        const initialCart = @json($initialCart);
        const cart = new Map();

        // 1500000 -> "Rp 1.500.000"
        function rupiah(value) {
            const number = Number(value) || 0;
            return 'Rp ' + number.toLocaleString('id-ID', { maximumFractionDigits: 2 });
        }

        function toNumber(value) {
            const number = parseFloat(value);
            return Number.isFinite(number) ? number : 0;
        }

        function currentMethod() {
            const checked = form.querySelector('input[name="payment_method"]:checked');
            return checked ? checked.value : 'cash';
        }

        function cartSubtotal() {
            let subtotal = 0;
            cart.forEach(function (line) {
                subtotal += line.price * line.qty;
            });
            return subtotal;
        }

        function discountValue() {
            return Math.max(toNumber(discountInput.value), 0);
        }

        function grandTotal() {
            return Math.max(cartSubtotal() - discountValue(), 0);
        }

        function showHint(message) {
            paymentHint.textContent = message || '';
            paymentHint.classList.toggle('text-danger', Boolean(message));
            paymentHint.classList.toggle('text-muted', !message);
        }

        // Input tersembunyi yang benar-benar dikirim ke server.
        // Nomor indeks disusun ulang setiap kali keranjang berubah.
        function syncHiddenInputs() {
            cartHidden.innerHTML = '';
            let index = 0;

            cart.forEach(function (line) {
                const itemInput = document.createElement('input');
                itemInput.type = 'hidden';
                itemInput.name = 'lines[' + index + '][item_id]';
                itemInput.value = line.id;
                cartHidden.appendChild(itemInput);

                const qtyInput = document.createElement('input');
                qtyInput.type = 'hidden';
                qtyInput.name = 'lines[' + index + '][quantity]';
                qtyInput.value = line.qty;
                cartHidden.appendChild(qtyInput);

                index++;
            });
        }

        function updateSummary() {
            const subtotal = cartSubtotal();
            const discount = discountValue();
            const total = Math.max(subtotal - discount, 0);
            const method = currentMethod();

            subtotalEl.textContent = rupiah(subtotal);
            grandTotalEl.textContent = rupiah(total);

            if (method === 'cash') {
                const paid = toNumber(paidInput.value);
                changeEl.textContent = rupiah(Math.max(paid - total, 0));
            } else {
                changeEl.textContent = rupiah(0);
            }

            let hint = '';
            let stockIssue = null;

            cart.forEach(function (line) {
                if (!stockIssue && line.qty > line.stock) {
                    stockIssue = line;
                }
            });

            if (cart.size === 0) {
                hint = 'Tambahkan minimal satu barang ke keranjang.';
            } else if (stockIssue) {
                hint = 'Jumlah ' + stockIssue.name + ' melebihi stok tersedia (' + stockIssue.stock + ' ' + stockIssue.unit + ').';
            } else if (discount > subtotal) {
                hint = 'Diskon tidak boleh melebihi subtotal.';
            } else if (method === 'cash' && toNumber(paidInput.value) < total) {
                hint = 'Uang yang diterima masih kurang dari grand total.';
            }

            showHint(hint);
            checkoutBtn.disabled = hint !== '';
        }

        function renderCart() {
            cartBody.innerHTML = '';

            cart.forEach(function (line) {
                const fragment = rowTemplate.content.cloneNode(true);
                const row = fragment.querySelector('[data-row]');
                row.dataset.id = line.id;

                fragment.querySelector('[data-name]').textContent = line.name;
                fragment.querySelector('[data-code]').textContent = line.code;
                fragment.querySelector('[data-price]').textContent = rupiah(line.price);
                fragment.querySelector('[data-unit]').textContent = line.unit;

                const qtyInput = fragment.querySelector('[data-qty]');
                qtyInput.value = line.qty;
                qtyInput.max = line.stock;

                fragment.querySelector('[data-subtotal]').textContent = rupiah(line.price * line.qty);

                cartBody.appendChild(fragment);
            });

            const hasItems = cart.size > 0;
            cartEmpty.classList.toggle('d-none', hasItems);
            cartTableWrapper.classList.toggle('d-none', !hasItems);
            cartCount.textContent = cart.size + ' barang';

            syncHiddenInputs();
            updateSummary();
        }

        function addItem(button) {
            const id = String(button.dataset.id);
            const stock = toNumber(button.dataset.stock);
            const existing = cart.get(id);

            if (existing) {
                if (existing.qty + 1 > stock) {
                    showHint('Stok ' + existing.name + ' hanya ' + stock + ' ' + existing.unit + '.');
                    return;
                }

                existing.qty += 1;
            } else {
                if (stock <= 0) {
                    showHint('Stok barang ini habis.');
                    return;
                }

                cart.set(id, {
                    id: id,
                    name: button.dataset.name,
                    code: button.dataset.code,
                    price: toNumber(button.dataset.price),
                    unit: button.dataset.unit,
                    stock: stock,
                    qty: 1
                });
            }

            renderCart();
        }

        function updatePaymentPanels() {
            const method = currentMethod();
            const isCash = method === 'cash';

            cashPanel.classList.toggle('d-none', !isCash);
            nonCashPanel.classList.toggle('d-none', isCash);

            // Input yang tidak dipakai dinonaktifkan supaya tidak ikut terkirim.
            paidInput.disabled = !isCash;
            paidInput.required = isCash;

            updateSummary();
        }

        if (catalog) {
            catalog.addEventListener('click', function (event) {
                const button = event.target.closest('[data-add-item]');
                if (button) {
                    addItem(button);
                }
            });
        }

        cartBody.addEventListener('input', function (event) {
            if (!event.target.matches('[data-qty]')) return;

            const row = event.target.closest('[data-row]');
            const line = cart.get(row.dataset.id);
            if (!line) return;

            let qty = toNumber(event.target.value);
            if (qty < 0.01) {
                qty = 0.01;
            }

            line.qty = qty;
            event.target.classList.toggle('is-invalid', qty > line.stock);
            row.querySelector('[data-subtotal]').textContent = rupiah(line.price * line.qty);

            syncHiddenInputs();
            updateSummary();
        });

        cartBody.addEventListener('change', function (event) {
            if (!event.target.matches('[data-qty]')) return;

            const row = event.target.closest('[data-row]');
            const line = cart.get(row.dataset.id);
            if (!line) return;

            let qty = toNumber(event.target.value);
            let message = '';

            if (qty > line.stock) {
                qty = line.stock;
                message = 'Jumlah ' + line.name + ' disesuaikan dengan stok tersedia (' + line.stock + ' ' + line.unit + ').';
            }

            if (qty < 0.01) {
                qty = 0.01;
            }

            line.qty = qty;
            event.target.value = qty;
            event.target.classList.remove('is-invalid');
            row.querySelector('[data-subtotal]').textContent = rupiah(line.price * line.qty);

            syncHiddenInputs();
            updateSummary();

            if (message) {
                showHint(message);
            }
        });

        cartBody.addEventListener('click', function (event) {
            const button = event.target.closest('[data-remove]');
            if (!button) return;

            const row = button.closest('[data-row]');
            if (row) {
                cart.delete(row.dataset.id);
                renderCart();
            }
        });

        discountInput.addEventListener('input', updateSummary);
        paidInput.addEventListener('input', updateSummary);

        // Filter kategori: sembunyikan kartu barang yang kategorinya tidak dipilih.
        // Barang yang tampil sudah disaring pencarian dari server, jadi keduanya bisa dipakai bersamaan.
        const categoryFilter = document.getElementById('category-filter');
        const categoryEmpty = document.getElementById('category-empty');

        if (categoryFilter) {
            categoryFilter.addEventListener('click', function (event) {
                const pill = event.target.closest('[data-category-filter]');
                if (!pill) return;

                const selected = pill.dataset.categoryFilter;   // '' = Semua

                categoryFilter.querySelectorAll('[data-category-filter]').forEach(function (button) {
                    const active = button === pill;
                    button.classList.toggle('btn-primary', active);
                    button.classList.toggle('btn-outline-secondary', !active);
                });

                let visible = 0;
                catalog.querySelectorAll('[data-product]').forEach(function (product) {
                    const show = selected === '' || product.dataset.category === selected;
                    product.classList.toggle('d-none', !show);
                    if (show) visible++;
                });

                categoryEmpty.classList.toggle('d-none', visible > 0);
            });
        }

        methodInputs.forEach(function (input) {
            input.addEventListener('change', updatePaymentPanels);
        });

        if (exactCashBtn) {
            exactCashBtn.addEventListener('click', function () {
                paidInput.value = grandTotal().toFixed(2);
                updateSummary();
            });
        }

        form.addEventListener('submit', function (event) {
            syncHiddenInputs();

            if (cart.size === 0) {
                event.preventDefault();
                showHint('Tambahkan minimal satu barang ke keranjang.');
                return;
            }

            // Cegah klik ganda saat transaksi sedang diproses.
            checkoutBtn.disabled = true;
            checkoutBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>Memproses...';
        });

        // Isi ulang keranjang setelah validasi gagal.
        initialCart.forEach(function (line) {
            const stock = toNumber(line.stock);
            if (stock <= 0) return;

            let qty = toNumber(line.qty);
            if (qty < 0.01) qty = 0.01;
            if (qty > stock) qty = stock;

            cart.set(String(line.id), {
                id: String(line.id),
                name: line.name,
                code: line.code,
                price: toNumber(line.price),
                unit: line.unit,
                stock: stock,
                qty: qty
            });
        });

        updatePaymentPanels();
        renderCart();
    });
</script>
@endpush
