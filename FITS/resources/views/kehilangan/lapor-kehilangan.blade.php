@extends('layouts.fits')

@section('title', 'Lapor Kehilangan — FITS')
@section('frame-class', 'has-nav')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/kehilangan.css') }}">
@endpush

{{-- Data dari LaporanKehilanganController::create(): $kategori (tabel kategori_barang) --}}

@section('page')
    @include('partials.app-bar', ['title' => 'FITS', 'back' => route('beranda')])

    <main class="page kehilangan">
        <h1 class="page-title kehilangan-title">Lapor Kehilangan</h1>
        <p class="page-lead">Isi detail barang yang hilang. Semakin lengkap, semakin mudah dicocokkan.</p>
        <hr class="divider">

        <form action="{{ route('lapor-kehilangan.langkah1') }}" method="post" enctype="multipart/form-data">
            @csrf
            @include('partials.form-errors')

            <div class="field kehilangan-first-field">
                <span class="field-label">Foto Barang (opsional)</span>
                <label class="upload-box" data-file-preview>
                    <input type="file" name="foto" accept="image/*">
                    @include('partials.icon', ['name' => 'image-plus'])
                    <span data-file-label>+ Tambah Foto</span>
                </label>
            </div>

            <div class="field">
                <label class="field-label" for="nama_barang">Nama Barang <span class="required">*</span></label>
                <input class="input" id="nama_barang" name="nama_barang" type="text" placeholder="Dompet kulit coklat" value="{{ old('nama_barang') }}" required>
            </div>

            <fieldset class="field">
                <legend class="field-label">Kategori <span class="required">*</span></legend>
                <div class="chip-group">
                    @foreach ($kategori as $item)
                        <label class="chip chip--box">
                            <input type="radio" name="id_kategori" value="{{ $item->id_kategori }}" @checked((int) old('id_kategori') === $item->id_kategori) required>
                            <span>{{ $item->nama_kategori }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="field">
                <label class="field-label" for="lokasi">Lokasi Terakhir Terlihat <span class="required">*</span></label>
                <div class="input-icon">
                    <input class="input" id="lokasi" name="lokasi" type="text" maxlength="150" placeholder="DSI Lantai 2" value="{{ old('lokasi') }}" required>
                    @include('partials.icon', ['name' => 'pin'])
                </div>
                @include('partials.peta-lokasi', ['target' => 'lokasi'])
            </div>

            <div class="field">
                <label class="field-label" for="tanggal_hilang">Tanggal Hilang</label>
                <div class="input-icon">
                    <input class="input" id="tanggal_hilang" name="tanggal_hilang" type="date" max="{{ now()->toDateString() }}" value="{{ old('tanggal_hilang') }}" data-date-input>
                    @include('partials.icon', ['name' => 'calendar'])
                </div>
            </div>

            <button class="button button-primary button-block button-caps kehilangan-submit" type="submit">Lanjut</button>
        </form>
    </main>

    @include('partials.bottom-nav', ['active' => 'laporan'])
@endsection
