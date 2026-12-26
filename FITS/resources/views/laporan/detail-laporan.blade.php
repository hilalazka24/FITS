@extends('layouts.fits')

@section('title', 'Detail Laporan — FITS')
@section('frame-class', 'has-nav')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/laporan.css') }}">
@endpush

{{-- Data dari LaporanController@show: $item, $riwayat --}}
@php
    $badge = ['Diverifikasi' => 'badge-yellow', 'Ditemukan' => 'badge-green', 'Selesai' => 'badge-gray'][$item['status']];
@endphp

@section('page')
    @include('partials.app-bar', ['title' => 'Detail Laporan', 'back' => route('daftar-laporan')])

    <main class="page laporan-detail">
        <section class="laporan-hero">
            <div class="laporan-hero__photo">
                <img src="{{ asset($item['foto']) }}" alt="{{ $item['nama'] }}">
                <span class="badge {{ $badge }}">{{ $item['status'] }}</span>
            </div>
            <div class="laporan-hero__body">
                <h1>{{ $item['nama'] }}</h1>
                <p>@include('partials.icon', ['name' => 'calendar']) Dilaporkan {{ $item['tanggal'] }} • {{ $item['lokasi'] }}</p>
            </div>
        </section>

        <section class="card laporan-timeline">
            <h2>Riwayat Status</h2>
            <ol>
                @foreach ($riwayat as $item)
                    <li class="is-{{ $item['status'] }}">
                        <span class="laporan-timeline__dot">@include('partials.icon', ['name' => $item['ikon']])</span>
                        <div>
                            <h3>{{ $item['judul'] }}</h3>
                            @if ($item['waktu'])
                                <p class="laporan-timeline__time">{{ $item['waktu'] }}</p>
                            @endif
                            @if ($item['ket'])
                                <p class="laporan-timeline__note">{{ $item['ket'] }}</p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    </main>

    @include('partials.bottom-nav', ['active' => 'laporan'])
@endsection
