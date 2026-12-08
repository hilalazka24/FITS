@extends('layouts.fits')

@section('title', 'Hasil Kecocokan — FITS')
@section('frame-class', 'has-nav frame-white')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/barang-temuan.css') }}">
@endpush

{{-- Data dari AiController@hasil: $hasil (tabel hasil_kecocokan, urut dari persentase tertinggi) --}}

@section('page')
    @include('partials.app-bar', ['title' => 'Hasil Kecocokan', 'back' => route('ai-filter')])

    <p class="kecocokan-summary">
        @if (count($hasil))
            Ditemukan <strong>{{ count($hasil) }} barang</strong> yang cocok dengan deskripsimu.
        @else
            Belum ada laporan barang temuan yang cocok. Coba ubah deskripsi atau cek lagi nanti.
        @endif
    </p>

    <main class="page kecocokan">
        @foreach ($hasil as $i => $item)
            <article class="kecocokan-card">
                <img src="{{ asset($item['foto']) }}" alt="{{ $item['nama'] }}">
                <div class="kecocokan-card__body">
                    <h2>{{ $item['nama'] }}</h2>
                    <p>{{ $item['lokasi'] }} · {{ $item['tanggal'] }}</p>
                    <div class="kecocokan-card__score">
                        <span>Tingkat kecocokan</span>
                        <strong class="{{ $i === 0 ? 'is-top' : '' }}">{{ $item['persen'] }}%</strong>
                    </div>
                    <div class="kecocokan-bar {{ $i === 0 ? 'is-top' : '' }}" role="progressbar" aria-valuenow="{{ $item['persen'] }}" aria-valuemin="0" aria-valuemax="100">
                        <span style="width: {{ $item['persen'] }}%"></span>
                    </div>
                    @if ($i === 0)
                        <a class="button button-navy button-block" href="{{ route('ajukan-verifikasi-klaim', $item['id']) }}">Lihat Detail &amp; Klaim</a>
                    @else
                        <a class="button button-outline button-block" href="{{ route('ajukan-verifikasi-klaim', $item['id']) }}">Lihat Detail</a>
                    @endif
                </div>
            </article>
        @endforeach

        <div class="alert alert-danger kecocokan-note">
            @include('partials.icon', ['name' => 'info'])
            <p>Hasil pencocokan dibuat otomatis dari deskripsimu dan mungkin tidak selalu akurat. Mohon verifikasi kembali detail barang sebelum klaim.</p>
        </div>
    </main>

    @include('partials.bottom-nav', ['active' => 'temuan'])
@endsection
