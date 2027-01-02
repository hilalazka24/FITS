@extends('layouts.fits')

@section('title', 'Hasil Filter — FITS')
@section('frame-class', 'has-nav')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/barang-temuan.css') }}">
@endpush

{{-- Data dari TemuanController@filter: $hasil dan $filterAktif --}}

@section('page')
    @include('partials.app-bar', ['title' => 'Hasil Filter', 'back' => route('filter-barang-temuan', request()->query())])

    <main class="page hasil-filter">
        <div class="chip-group hasil-filter__chips">
            @foreach ($filterAktif as $item)
                <a class="hasil-filter__chip {{ $item['gelap'] ? 'is-dark' : '' }}" href="{{ $item['hapus'] }}" aria-label="Hapus filter {{ $item['label'] }}">
                    {{ $item['label'] }} @include('partials.icon', ['name' => 'x'])
                </a>
            @endforeach
            <a class="hasil-filter__chip is-add" href="{{ route('filter-barang-temuan', request()->query()) }}">
                @include('partials.icon', ['name' => 'plus']) Tambah Filter
            </a>
        </div>

        <p class="hasil-filter__count">Menampilkan {{ count($hasil) }} hasil pencarian</p>

        @forelse ($hasil as $item)
            <a class="card hasil-card" href="{{ route('ajukan-verifikasi-klaim', $item['id']) }}">
                @if ($item['foto'])
                    <img class="hasil-card__thumb" src="{{ asset($item['foto']) }}" alt="" width="96" height="96">
                @else
                    <span class="hasil-card__thumb hasil-card__thumb--empty">@include('partials.icon', ['name' => 'id-card'])</span>
                @endif
                <div class="hasil-card__body">
                    <h2>{{ $item['nama'] }}</h2>
                    <p>@include('partials.icon', ['name' => 'pin']) {{ $item['lokasi'] }}</p>
                    <p>@include('partials.icon', ['name' => 'clock']) {{ $item['waktu'] }}</p>
                    @if ($item['cocok'])
                        <span class="hasil-card__match">@include('partials.icon', ['name' => 'check-circle']) Cocok dengan laporanmu</span>
                    @else
                        <span class="badge badge-gray badge-square">{{ $item['diklaim'] ? 'Sudah diklaim' : 'Belum diambil' }}</span>
                    @endif
                </div>
            </a>
        @empty
            <p class="hasil-filter__end">Barang tidak ditemukan. Coba kurangi filter.</p>
        @endforelse

        @if (count($hasil))
            <p class="hasil-filter__end">-- Akhir hasil --</p>
        @endif
    </main>

    @include('partials.bottom-nav', ['active' => 'temuan'])
@endsection
