@extends('layouts.app')

@section('title', 'FITS — Find Items in ITS')
@section('description', 'Sistem lost & found terpadu untuk mahasiswa ITS. Laporkan barang hilang atau temukan barang milikmu dengan mudah.')
@section('body-class', 'pembuka-page')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/halamanpembuka.css') }}">
@endpush

{{--
    Halaman Pembuka (storyboard "Masuk melalui MyITS SSO", layar 1).
    Tombol "Masuk dengan MyITS" membuka GET /login yang diproses LoginController::mulai_login_sso().
--}}
@section('content')
    <main class="pembuka-screen">
        <section class="pembuka-identity" aria-labelledby="pembuka-title">
            <div class="pembuka-logo">
                <span>FITS</span>
            </div>
            <h1 id="pembuka-title">Find Items in ITS</h1>
            <p>Sistem lost &amp; found terpadu untuk mahasiswa ITS. Laporkan barang hilang atau temukan barang milikmu dengan mudah.</p>
        </section>

        <section class="pembuka-action">
            <a class="button button-primary pembuka-login" href="{{ route('login') }}">
                <svg class="icon" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M14 4h5a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-5" />
                    <path d="m10 8 4 4-4 4M14 12H4" />
                </svg>
                Masuk dengan MyITS
            </a>
            <p class="pembuka-sso">Single Sign-On (SSO) terintegrasi</p>
        </section>
    </main>
@endsection
