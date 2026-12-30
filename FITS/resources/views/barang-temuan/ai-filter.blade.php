@extends('layouts.fits')

@section('title', 'AI Filter — FITS')

@push('styles')
    {{-- temuan.css: gaya kotak kamera, sama dengan halaman Lapor Temuan --}}
    <link rel="stylesheet" href="{{ asset('css/pages/temuan.css') }}">
    <link rel="stylesheet" href="{{ asset('css/pages/barang-temuan.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/pages/ai-filter.js') }}" defer></script>
@endpush

@section('page')
    @include('partials.app-bar', ['title' => 'AI Filter', 'back' => route('barang-temuan')])

    <main class="page ai-filter">
        {{-- Halaman dari AiController::create(), diproses oleh AiController::cari() --}}
        <form action="{{ route('ai.cari') }}" method="post">
            @csrf
            @include('partials.form-errors')

            {{-- Diisi oleh ai-filter.js dari foto --}}
            <input type="hidden" name="jenis">
            <input type="hidden" name="ciri">

            {{-- Foto dikenali di browser (public/js/pages/ai-filter.js). Input foto sengaja tanpa "name" supaya tidak ikut terkirim. --}}
            <section class="ai-foto" data-ai-foto data-label="{{ asset('js/ai-label.json') }}">
                <h2 class="ai-foto__judul">Cari dengan foto</h2>
                <div class="temuan-camera card">
                    <img class="temuan-camera__preview" alt="Foto barang yang dicari" hidden data-camera-preview>
                    <video class="temuan-camera__video" autoplay playsinline muted hidden data-camera-video></video>
                    <div class="temuan-camera__empty" data-camera-empty>
                        <span class="temuan-camera__circle">@include('partials.icon', ['name' => 'camera'])</span>
                        <p>Foto barang yang mirip, atau pakai foto lama barangmu.<br>AI mengenali jenis dan warnanya.</p>
                    </div>
                    <div class="temuan-camera__controls" hidden data-camera-controls>
                        <button class="temuan-camera__control" type="button" data-camera-close>Batal</button>
                        <button class="temuan-camera__shutter" type="button" data-camera-shutter aria-label="Jepret foto"></button>
                        <button class="temuan-camera__control" type="button" data-camera-switch>Ganti</button>
                    </div>
                </div>
                <input type="file" accept="image/*" capture="environment" hidden data-camera-fallback>
                <div class="temuan-camera-actions">
                    <label class="button button-outline-blue button-with-icon">
                        <input class="sr-only" type="file" accept="image/*">
                        @include('partials.icon', ['name' => 'gallery']) Dari Galeri
                    </label>
                    <button class="button button-blue button-with-icon temuan-camera-shoot" type="button" data-camera-open>
                        @include('partials.icon', ['name' => 'camera']) Ambil Foto
                    </button>
                </div>
                <p class="ai-foto__status" role="status" hidden data-ai-status></p>

                <div class="ai-foto__hasil" hidden data-ai-hasil>
                    <p class="field-label" id="ai-barang-label">Barang terdeteksi</p>
                    <div class="ai-foto__daftar" role="group" aria-labelledby="ai-barang-label" data-ai-barang></div>
                    <p class="field-label" id="ai-warna-label">Warna terdeteksi</p>
                    <div class="ai-foto__daftar" role="group" aria-labelledby="ai-warna-label" data-ai-warna></div>
                    <button class="button button-navy button-block button-with-icon" type="submit">
                        Lihat Barang yang Cocok @include('partials.icon', ['name' => 'arrow-right'])
                    </button>
                    <p class="ai-foto__catatan">Salah tebak? Ketuk pilihan lain, atau foto ulang barangnya dari dekat.</p>
                </div>
                <p class="ai-foto__catatan">Foto diproses di perangkatmu dan tidak dikirim ke server.</p>
            </section>
        </form>
    </main>
@endsection
