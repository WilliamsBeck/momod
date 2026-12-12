@extends('layouts.app')

@section('title', 'Stok Barang')

@section('content')
    {{-- HPP, nilai stok, dan total nilai stok hanya untuk master. Admin cukup melihat jumlah stok dan status. --}}
    <x-page-header title="Stok Barang"
                   :subtitle="'Stok minimum otomatis: penjualan ' . $store->sales_period_days . ' hari terakhir, lama tunggu ' . $store->lead_time_days . ' hari, stok pengaman ' . $store->safety_days . ' hari'">
        @if (auth()->user()->isMaster())
            {{-- Periode penjualan, lama tunggu, stok pengaman, dan opsi ubah semua ke Otomatis (modal di bawah tabel) --}}
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#reorder-settings-modal">
                <i class="bi bi-gear me-1"></i>Pengaturan otomatis
            </button>
        @endif
    </x-page-header>

    <div class="card">
        <div class="card-header">
            @if ($errors->any())
                <div class="alert alert-danger py-2 mb-3">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <span>{{ $errors->first() }}</span>
                </div>
            @endif

            <form method="GET" action="{{ route('stocks.index') }}" class="row g-2 align-items-end">
                <div class="col-sm-6 col-lg-2">
                    <label for="category_id" class="form-label small mb-1">Kategori</label>
                    <select name="category_id" id="category_id" class="form-select form-select-sm">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected(request('category_id') == $category->id)>{{ $category->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-sm-6 col-lg-2">
                    <label for="supplier_id" class="form-label small mb-1">Supplier</label>
                    <select name="supplier_id" id="supplier_id" class="form-select form-select-sm">
                        <option value="">Semua supplier</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected(request('supplier_id') == $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-sm-6 col-lg-2">
                    <label for="status" class="form-label small mb-1">Status stok</label>
                    <select name="status" id="status" class="form-select form-select-sm">
                        <option value="">Semua status</option>
                        <option value="out" @selected(request('status') === 'out')>Habis</option>
                        <option value="low" @selected(request('status') === 'low')>Menipis</option>
                        <option value="safe" @selected(request('status') === 'safe')>Aman</option>
                    </select>
                </div>

                <div class="col-sm-6 col-lg-2">
                    <label for="date" class="form-label small mb-1">Posisi per tanggal</label>
                    <input type="date" name="date" id="date" value="{{ request('date') }}" class="form-control form-control-sm">
                </div>

                <div class="col-sm-6 col-lg-2">
                    <label for="q" class="form-label small mb-1">Pencarian</label>
                    <input type="search" name="q" id="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Cari kode atau nama">
                </div>

                <div class="col-sm-6 col-lg-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
                    <a href="{{ route('stocks.index') }}" class="btn btn-sm btn-link">Reset</a>
                </div>
            </form>
        </div>

        @if ($date)
            <div class="card-body border-bottom py-2 text-muted small">
                Posisi stok per tanggal {{ $date->format('d/m/Y') }}. Stok dan HPP diambil dari pergerakan stok terakhir sampai akhir hari itu.
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Kategori</th>
                        <th class="text-end">Stok</th>
                        <th class="text-end">Stok minimum</th>
                        <th>Status</th>
                        @if (auth()->user()->isMaster())
                            <th class="text-end">HPP</th>
                            <th class="text-end">Nilai stok</th>
                        @endif
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($items as $item)
                        <tr>
                            <td class="text-nowrap">{{ $item->code }}</td>
                            <td class="fw-semibold">{{ $item->name }}</td>
                            <td>{{ $item->category->name }}</td>
                            <td class="text-end text-nowrap">
                                {{ number_format($item->display_stock, 2, ',', '.') }} {{ $item->unit }}
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-2 text-nowrap">
                                    {{-- Arahkan kursor ke angka untuk melihat rumus atau saran otomatisnya --}}
                                    <span title="{{ $item->min_stock_formula === null
                                        ? \App\Services\ReorderPointCalculator::NOT_ENOUGH_DATA
                                        : ($item->min_stock_mode === 'auto' ? $item->min_stock_formula : 'Saran otomatis: ' . $item->min_stock_formula) }}">{{ number_format($item->min_stock, 2, ',', '.') }} {{ $item->unit }}</span>
                                    @if ($item->min_stock_mode === 'auto')
                                        <span class="badge bg-primary-subtle text-primary-emphasis">Otomatis</span>
                                    @endif
                                    @if (auth()->user()->isMaster())
                                        {{-- Membuka satu modal bersama di bawah tabel, isinya diambil dari data-* tombol ini --}}
                                        <button type="button" class="btn btn-sm btn-link p-0 text-secondary" title="Ubah stok minimum"
                                                data-bs-toggle="modal" data-bs-target="#min-stock-modal"
                                                data-action="{{ route('stocks.min-stock', $item) }}"
                                                data-name="{{ $item->name }}"
                                                data-unit="{{ $item->unit }}"
                                                data-mode="{{ $item->min_stock_mode }}"
                                                data-min="{{ (float) $item->min_stock }}"
                                                data-formula="{{ $item->min_stock_formula }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                            <td>
                                @if ($item->display_status === 'Habis')
                                    <span class="badge text-bg-danger">Habis</span>
                                @elseif ($item->display_status === 'Menipis')
                                    <span class="badge text-bg-warning">Menipis</span>
                                @else
                                    <span class="badge text-bg-success">Aman</span>
                                @endif
                            </td>
                            @if (auth()->user()->isMaster())
                                <td class="text-end text-nowrap">Rp {{ number_format($item->display_hpp, 0, ',', '.') }}</td>
                                <td class="text-end text-nowrap">Rp {{ number_format($item->display_value, 0, ',', '.') }}</td>
                            @endif
                            <td class="text-end text-nowrap">
                                <a href="{{ route('stock-cards.index', ['item_id' => $item->id]) }}" class="btn btn-sm btn-outline-secondary">
                                    <i class="bi bi-journal-text me-1"></i>Kartu Stok
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()->isMaster() ? 9 : 7 }}" class="text-center text-muted py-4">
                                {{ request()->hasAny(['category_id', 'supplier_id', 'status', 'date', 'q']) ? 'Tidak ada barang yang cocok dengan filter.' : 'Belum ada barang.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if (auth()->user()->isMaster())
                    <tfoot>
                        <tr>
                            <th colspan="7" class="text-end">Total nilai stok</th>
                            <th class="text-end text-nowrap">Rp {{ number_format($totalValue, 0, ',', '.') }}</th>
                            <th></th>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>

        @if ($items->hasPages())
            <div class="card-body border-top">
                {{ $items->links() }}
            </div>
        @endif
    </div>

    @if (auth()->user()->isMaster())
        {{-- Pengaturan stok minimum otomatis: lama tunggu dan stok pengaman --}}
        <div class="modal fade" id="reorder-settings-modal" tabindex="-1" aria-labelledby="reorder-settings-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" action="{{ route('stocks.reorder-settings') }}" class="modal-content">
                    @csrf
                    @method('PUT')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="reorder-settings-title">Pengaturan stok minimum otomatis</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <p class="small text-muted">
                            Untuk barang mode Otomatis:<br>
                            <strong>stok minimum = rata-rata terjual per hari × (lama tunggu + stok pengaman)</strong><br>
                            Contoh: laku 8 sak per hari, lama tunggu 3 hari, pengaman 2 hari, maka stok minimum 8 × 5 = 40 sak.
                        </p>

                        {{-- Periode penjualan yang dipakai untuk menghitung rata-rata per hari --}}
                        <label class="form-label d-block">Referensi penjualan</label>
                        <div class="btn-group w-100" role="group" aria-label="Referensi penjualan">
                            @foreach (\App\Services\ReorderPointCalculator::PERIODS as $period)
                                <input type="radio" class="btn-check" name="sales_period_days" id="period-{{ $period }}" value="{{ $period }}"
                                       @checked(old('sales_period_days', $store->sales_period_days) == $period)>
                                <label class="btn btn-outline-primary" for="period-{{ $period }}">{{ $period }} hari terakhir</label>
                            @endforeach
                        </div>
                        <div class="form-text mb-3">7 hari mengikuti tren terbaru, 30 hari lebih stabil.</div>

                        <x-input name="lead_time_days" label="Lama tunggu barang dari supplier (hari)" type="number"
                                 :value="$store->lead_time_days" required min="1" max="90" step="1" />
                        <div class="form-text mt-n2 mb-3">Berapa hari sejak pesan ke supplier sampai barang datang.</div>

                        <x-input name="safety_days" label="Stok pengaman (hari)" type="number"
                                 :value="$store->safety_days" required min="0" max="60" step="1" />
                        <div class="form-text mt-n2 mb-3">Cadangan kalau penjualan sedang ramai atau barang telat datang.</div>

                        {{-- Opsi: semua barang Manual yang datanya cukup diubah ke Otomatis saat disimpan --}}
                        <div class="form-check border rounded p-3 ps-5 mb-3">
                            <input type="hidden" name="apply_to_all" value="0">
                            <input class="form-check-input" type="checkbox" name="apply_to_all" value="1" id="apply-to-all">
                            <label class="form-check-label fw-semibold" for="apply-to-all">Ubah semua barang ke mode Otomatis</label>
                            <div class="form-text">Stok minimum manual diganti hasil hitungan. Barang yang belum punya cukup data penjualan tetap Manual.</div>
                        </div>

                        <div class="small text-muted"><i class="bi bi-info-circle me-1"></i>Setelah disimpan, barang mode Otomatis langsung dihitung ulang.</div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Satu modal untuk semua barang. Saat dibuka, script di bawah mengisi nama, angka, dan alamat form dari tombol yang diklik. --}}
        <div class="modal fade" id="min-stock-modal" tabindex="-1" aria-labelledby="min-stock-modal-title" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <form method="POST" class="modal-content" id="min-stock-form">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h2 class="modal-title h5" id="min-stock-modal-title">Stok minimum <span data-field="name"></span></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <div class="btn-group w-100 mb-3" role="group" aria-label="Mode stok minimum">
                            <input type="radio" class="btn-check" name="min_stock_mode" id="mode-manual" value="manual">
                            <label class="btn btn-outline-primary" for="mode-manual">Manual</label>
                            <input type="radio" class="btn-check" name="min_stock_mode" id="mode-auto" value="auto">
                            <label class="btn btn-outline-primary" for="mode-auto">Otomatis</label>
                        </div>

                        <div id="min-stock-manual">
                            <label for="min-stock-input" class="form-label">Stok minimum</label>
                            <div class="input-group">
                                <input type="number" name="min_stock" id="min-stock-input" min="0" step="0.01" class="form-control">
                                <span class="input-group-text" data-field="unit"></span>
                            </div>
                        </div>

                        <div id="min-stock-auto" class="text-muted small">
                            <div data-field="auto-text"></div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        @push('scripts')
            <script>
                // Isi modal dari data-* tombol pensil yang diklik
                const modal = document.getElementById('min-stock-modal');
                const form = document.getElementById('min-stock-form');
                const input = document.getElementById('min-stock-input');

                // Mode Manual: tampilkan isian angka. Mode Otomatis: sembunyikan, angka tidak dikirim.
                function showMode(mode) {
                    const isManual = mode === 'manual';
                    document.getElementById('min-stock-manual').hidden = ! isManual;
                    document.getElementById('min-stock-auto').hidden = isManual;
                    input.disabled = ! isManual;
                    input.required = isManual;
                }

                modal.addEventListener('show.bs.modal', function (event) {
                    const data = event.relatedTarget.dataset;

                    form.action = data.action;
                    modal.querySelector('[data-field="name"]').textContent = data.name;
                    modal.querySelector('[data-field="unit"]').textContent = data.unit;
                    input.value = data.min;

                    modal.querySelector('[data-field="auto-text"]').textContent = data.formula
                        ? 'Dihitung dari penjualan: ' + data.formula + ' ' + data.unit + '.'
                        : 'Data penjualan belum cukup. Angka sekarang (' + data.min + ' ' + data.unit + ') tetap dipakai sampai datanya cukup.';

                    document.getElementById(data.mode === 'auto' ? 'mode-auto' : 'mode-manual').checked = true;
                    showMode(data.mode === 'auto' ? 'auto' : 'manual');
                });

                form.querySelectorAll('input[name="min_stock_mode"]').forEach(function (radio) {
                    radio.addEventListener('change', function () {
                        showMode(this.value);
                    });
                });
            </script>
        @endpush
    @endif
@endsection
