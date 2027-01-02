@extends('layouts.fits')

@section('title', 'Peta Pos Penyerahan Barang — FITS')
@section('frame-class', 'peta-frame')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/temuan.css') }}">
    <link rel="stylesheet" href="{{ asset('css/peta-lokasi.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/peta-lokasi.js') }}" defer></script>
@endpush

{{-- Data dari LaporanTemuanController::pos_penyerahan(): $pos dan $kembali --}}

@section('page')
    {{-- Peta kampus ITS dari OpenStreetMap (bisa digeser/zoom); tombol target menampilkan posisi pengguna. --}}
    <main class="peta" data-peta data-hanya-lihat data-lat="-7.2820" data-lng="112.7950" data-zoom="16">
        <div class="peta__map" data-peta-kanvas tabindex="0" role="img" aria-label="Peta kampus ITS"></div>

        <div class="peta__top">
            <a class="peta__round" href="{{ $kembali }}" aria-label="Kembali">@include('partials.icon', ['name' => 'back'])</a>
            <span class="peta__chip">Pos Drop-off</span>
            <button class="peta__round" type="button" aria-label="Lokasi saya" data-peta-gps>@include('partials.icon', ['name' => 'target'])</button>
        </div>

        <div class="peta-lokasi__zoom peta__zoom">
            <button type="button" data-peta-zoom="1" aria-label="Perbesar peta">+</button>
            <button type="button" data-peta-zoom="-1" aria-label="Perkecil peta">&minus;</button>
        </div>
        <span class="peta-lokasi__atribusi peta__atribusi">&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a></span>

        <section class="peta__sheet">
            <div class="peta__head">
                <span class="peta__icon">@include('partials.icon', ['name' => 'pos'])</span>
                <div>
                    <h1>{{ $pos['nama'] }}</h1>
                    <p>@include('partials.icon', ['name' => 'clock']) Operasional: {{ $pos['jam'] }}</p>
                </div>
                <span class="peta__distance">{{ $pos['jarak'] }}</span>
            </div>

            <dl class="peta__info">
                <div><dt>Kontak Petugas</dt><dd>{{ $pos['kontak'] }}</dd></div>
                <div><dt>Status</dt><dd class="peta__status">{{ $pos['status'] }}</dd></div>
            </dl>

            <div class="peta__actions">
                <a class="button button-gray" href="{{ route('beranda') }}">Kembali ke Beranda</a>
                <a class="button button-navy button-with-icon" href="{{ $pos['peta'] }}" target="_blank" rel="noopener">
                    @include('partials.icon', ['name' => 'directions']) Buka Petunjuk Arah
                </a>
            </div>
        </section>
    </main>
@endsection
