@extends('layouts.app')

@section('title', 'Laporan')

@section('content')
    <x-page-header title="Laporan" subtitle="Pilih laporan yang ingin dilihat atau dicetak" />

    <div class="row g-3">
        @foreach ($cards as $card)
            <div class="col-sm-6 col-xl-4">
                @if ($card['url'])
                    {{-- Route sudah ada: kartu bisa diklik --}}
                    <a href="{{ $card['url'] }}" class="card h-100 text-decoration-none text-reset">
                        <div class="card-body d-flex gap-3">
                            <i class="bi {{ $card['icon'] }} fs-3 text-primary"></i>
                            <div>
                                <div class="fw-semibold mb-1">{{ $card['title'] }}</div>
                                <div class="text-muted small">{{ $card['description'] }}</div>
                            </div>
                        </div>
                    </a>
                @else
                    {{-- Route belum dibuat: abu-abu, tanpa link --}}
                    <div class="card h-100 bg-body-tertiary text-muted" aria-disabled="true">
                        <div class="card-body d-flex gap-3">
                            <i class="bi {{ $card['icon'] }} fs-3"></i>
                            <div>
                                <div class="fw-semibold mb-1">{{ $card['title'] }} <span class="badge text-bg-secondary ms-1">Segera</span></div>
                                <div class="small">{{ $card['description'] }}</div>
                            </div>
                        </div>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
@endsection
