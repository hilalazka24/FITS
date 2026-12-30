@extends('layouts.fits')

@section('title', 'Pusat Bantuan — FITS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/profil.css') }}">
@endpush

{{-- Data dari BantuanController::index(): $faq (tabel pusat_bantuan) dan $kontak.
     Halaman ini belum ada desainnya di Figma; memakai gaya halaman Pengaturan Akun. --}}

@section('page')
    @include('partials.app-bar', ['title' => 'Pusat Bantuan', 'back' => route('profil-akun')])

    <main class="page pengaturan bantuan">
        <h2 class="pengaturan-group">Pertanyaan yang Sering Diajukan</h2>
        <section class="card pengaturan-card">
            @forelse ($faq as $item)
                <details class="bantuan-faq">
                    <summary>
                        <span class="pengaturan-icon is-blue">@include('partials.icon', ['name' => 'help'])</span>
                        <span class="pengaturan-label">{{ $item->pertanyaan_faq }}</span>
                        @include('partials.icon', ['name' => 'chevron-right'])
                    </summary>
                    <p>{{ $item->jawaban_faq }}</p>
                </details>
            @empty
                <p class="bantuan-kosong">Belum ada pertanyaan.</p>
            @endforelse
        </section>

        <h2 class="pengaturan-group">Hubungi Pengelola</h2>
        <section class="card pengaturan-card">
            <div class="pengaturan-row">
                <span class="pengaturan-icon is-yellow">@include('partials.icon', ['name' => 'mail'])</span>
                <span class="pengaturan-label">{{ $kontak }}</span>
            </div>
        </section>
    </main>
@endsection
