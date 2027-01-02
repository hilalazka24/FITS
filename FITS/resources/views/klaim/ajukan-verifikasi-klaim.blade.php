@extends('layouts.fits')

@section('title', 'Detail Barang Temuan — FITS')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/klaim.css') }}">
@endpush

{{-- Data dari TemuanController@show: $barang (hanya info umum) --}}

@section('page')
    @include('partials.app-bar', ['title' => 'Verifikasi Klaim', 'back' => route('barang-temuan')])

    <main class="page klaim klaim-detail">
        @include('partials.form-errors')

        <div class="klaim-detail__photo">
            <img src="{{ asset($barang['foto']) }}" alt="{{ $barang['nama'] }}">
            <span class="badge badge-yellow-soft klaim-detail__badge">{{ $barang['diklaim'] ? 'Sudah diklaim' : 'Belum diklaim' }}</span>
        </div>

        <h1 class="klaim-detail__title">{{ $barang['nama'] }}</h1>
        <p class="klaim-detail__found">@include('partials.icon', ['name' => 'pin']) Ditemukan di {{ $barang['ditemukan'] }}</p>

        <section class="card klaim-info">
            <dl class="info-list">
                @foreach ($barang['detail'] as $label => $nilai)
                    <div><dt>{{ $label }}</dt><dd>{{ $nilai }}</dd></div>
                @endforeach
                <div><dt>Status</dt><dd><span class="badge klaim-status">{{ $barang['diklaim'] ? 'Sudah diklaim' : 'Belum diklaim' }}</span></dd></div>
            </dl>
        </section>

        <div class="alert alert-warning klaim-alert">
            @include('partials.icon', ['name' => 'info'])
            <p>Detail lengkap barang baru bisa dilihat setelah verifikasi kepemilikan berhasil.</p>
        </div>

        {{-- Tombol ini diproses oleh KlaimController@ajukan --}}
        <form action="{{ route('klaim.ajukan') }}" method="post">
            @csrf
            <input type="hidden" name="id_laporan" value="{{ $barang['id'] }}">
            <button class="button button-navy button-block button-with-icon klaim-submit" type="submit" @disabled($barang['diklaim'])>
                Ajukan Klaim @include('partials.icon', ['name' => 'arrow-right'])
            </button>
        </form>
    </main>
@endsection
