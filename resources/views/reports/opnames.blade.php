@extends('layouts.app')

@section('title', 'Laporan Hasil Opname')

@section('content')
    <x-page-header title="Laporan Hasil Opname" subtitle="Nilai stok sistem, nilai fisik, dan selisihnya per sesi opname">
        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Kembali</a>
        @if ($opname)
            <a href="{{ route('reports.opnames', ['opname' => $opname->id, 'export' => 'pdf']) }}" class="btn btn-primary">
                <i class="bi bi-file-earmark-pdf me-1"></i>Unduh PDF
            </a>
        @endif
    </x-page-header>

    @if ($opnames->isEmpty())
        <div class="card">
            <div class="card-body text-center text-muted py-4">Belum ada stock opname yang sudah final.</div>
        </div>
    @else
        <div class="card mb-3">
            <div class="card-body">
                <form method="GET" action="{{ route('reports.opnames') }}" class="row g-2 align-items-end">
                    <div class="col-md-6 col-lg-5">
                        <label for="opname" class="form-label mb-1">Sesi opname</label>
                        <select name="opname" id="opname" class="form-select form-select-sm">
                            @foreach ($opnames as $option)
                                <option value="{{ $option->id }}" @selected($opname && $option->id === $opname->id)>
                                    {{ $option->code }} · {{ $option->category->name ?? 'Semua barang' }} · {{ $option->finalized_at->format('d/m/Y') }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">Terapkan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-sm-6 col-lg-3">
                        <div class="text-muted small">Cakupan</div>
                        <div>{{ $opname->category->name ?? 'Semua barang' }}</div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="text-muted small">Dibuat oleh</div>
                        <div>{{ $opname->user->name }}, {{ $opname->created_at->format('d/m/Y') }}</div>
                    </div>
                    <div class="col-sm-6 col-lg-3">
                        <div class="text-muted small">Difinalisasi oleh</div>
                        <div>{{ $opname->finalizer->name }}, {{ $opname->finalized_at->format('d/m/Y') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <div class="text-muted small">Total nilai stok sistem</div>
                    <div class="fs-5 fw-semibold">Rp {{ number_format($summary['system'], 0, ',', '.') }}</div>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <div class="text-muted small">Total nilai fisik</div>
                    <div class="fs-5 fw-semibold">Rp {{ number_format($summary['physical'], 0, ',', '.') }}</div>
                </div></div>
            </div>
            <div class="col-md-4">
                <div class="card h-100"><div class="card-body">
                    <div class="text-muted small">Total nilai selisih</div>
                    <div class="fs-5 fw-semibold {{ $summary['total'] < 0 ? 'text-danger' : ($summary['total'] > 0 ? 'text-success' : '') }}">
                        Rp {{ number_format($summary['total'], 0, ',', '.') }}
                    </div>
                    <div class="small text-muted mt-1">
                        Lebih <span class="text-success">Rp {{ number_format($summary['plus'], 0, ',', '.') }}</span>
                        · Kurang <span class="text-danger">Rp {{ number_format($summary['minus'], 0, ',', '.') }}</span>
                    </div>
                </div></div>
            </div>
        </div>

        <div class="card">
            <div class="table-responsive">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Barang</th>
                            <th class="text-end">Stok sistem</th>
                            <th class="text-end">Jumlah fisik</th>
                            <th class="text-end">Selisih</th>
                            <th class="text-end">HPP</th>
                            <th class="text-end">Nilai selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            @php $color = $row['difference'] < 0 ? 'text-danger' : ($row['difference'] > 0 ? 'text-success' : ''); @endphp
                            <tr class="{{ $row['difference'] == 0 ? 'text-muted' : '' }}">
                                <td class="text-nowrap">{{ $row['code'] }}</td>
                                <td>{{ $row['name'] }}</td>
                                <td class="text-end text-nowrap">{{ number_format($row['system'], 2, ',', '.') }} {{ $row['unit'] }}</td>
                                <td class="text-end text-nowrap">{{ number_format($row['physical'], 2, ',', '.') }}</td>
                                <td class="text-end text-nowrap {{ $color }}">{{ $row['difference'] > 0 ? '+' : '' }}{{ number_format($row['difference'], 2, ',', '.') }}</td>
                                <td class="text-end text-nowrap">Rp {{ number_format($row['cost'], 0, ',', '.') }}</td>
                                <td class="text-end text-nowrap {{ $color }}">Rp {{ number_format($row['value'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
