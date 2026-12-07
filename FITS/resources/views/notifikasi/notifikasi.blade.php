@extends('layouts.fits')

@section('title', 'Notifikasi — FITS')
@section('frame-class', 'has-nav')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/notifikasi.css') }}">
@endpush

{{-- Data dari NotifikasiController@index: $grup ('Terbaru' = belum dibaca, 'Sebelumnya' = sudah dibaca) --}}

@section('page')
    @include('partials.app-bar', ['title' => 'Notifikasi', 'back' => route('profil-akun')])

    <main class="page notifikasi">
        @if (empty($grup))
            <p class="eyebrow notifikasi-group">Belum ada notifikasi.</p>
        @endif

        @foreach ($grup as $judulGrup => $daftar)
            <h2 class="eyebrow notifikasi-group">{{ $judulGrup }}</h2>

            @foreach ($daftar as $item)
                <article class="notif notif--{{ $item['jenis'] }}">
                    <span class="notif__icon">@include('partials.icon', ['name' => $item['ikon']])</span>
                    <div class="notif__body">
                        <div class="notif__head">
                            <h3>{{ $item['judul'] }}</h3>
                            <time>{{ $item['waktu'] }}</time>
                        </div>
                        <p>{{ $item['pesan'] }}</p>
                    </div>
                    <div class="notif__actions">
                        @foreach ($item['aksi'] as [$label, $url, $gaya])
                            <a class="button button-sm {{ $gaya }}" href="{{ $url }}">{{ $label }}</a>
                        @endforeach
                    </div>
                </article>
            @endforeach
        @endforeach
    </main>

    @include('partials.bottom-nav', ['active' => 'profil'])
@endsection
