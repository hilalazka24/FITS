@extends('layouts.fits')

@section('title', 'Detail Laporan Temuan — FITS')
@section('frame-class', 'has-nav')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/pages/temuan.css') }}">
@endpush

@push('scripts')
    <script src="{{ asset('js/pages/temuan.js') }}" defer></script>
@endpush

{{-- Data dari LaporanTemuanController::form_detail(): $kategori (tabel kategori_barang), $isian (isian sebelumnya) --}}
@php
    $pertanyaanLama = old('pertanyaan', $isian['pertanyaan'] ?? []);
    $jawabanLama = old('jawaban', $isian['jawaban'] ?? []);
@endphp

@section('page')
    @include('partials.app-bar', ['title' => 'Lapor Temuan', 'back' => route('unggah-foto-laporan-temuan')])

    <main class="page temuan">
        @include('temuan.partials.stepper', ['step' => 2, 'caption' => 'Lokasi Penemuan'])

        <p class="page-lead temuan-lead">Bantu orang lain menemukan barang mereka yang hilang.</p>

        {{-- Diproses oleh LaporanTemuanController::ringkasan() --}}
        <form action="{{ route('lapor-temuan.ringkasan') }}" method="post">
            @csrf
            @include('partials.form-errors')

            {{-- Peta pemilih lokasi: ketuk peta atau tekan "Gunakan lokasi saya" -> kolom Lokasi Penemuan terisi (public/js/peta-lokasi.js). --}}
            @include('partials.peta-lokasi', ['target' => 'lokasi_temuan'])

            <div class="field">
                <label class="field-label" for="nama_barang">Nama Barang <span class="required">*</span></label>
                <input class="input" id="nama_barang" name="nama_barang" type="text" placeholder="Dompet kulit coklat" value="{{ old('nama_barang', $isian['nama_barang'] ?? '') }}" required>
            </div>

            <fieldset class="field temuan-fieldset">
                <legend class="field-label">Kategori <span class="required">*</span></legend>
                <div class="chip-group">
                    @foreach ($kategori as $item)
                        <label class="chip chip--box">
                            <input type="radio" name="id_kategori" value="{{ $item->id_kategori }}" @checked((int) old('id_kategori', $isian['id_kategori'] ?? 0) === $item->id_kategori) required>
                            <span>{{ $item->nama_kategori }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div class="field">
                <label class="field-label" for="lokasi_temuan">Lokasi Penemuan <span class="required">*</span></label>
                <div class="input-icon">
                    <input class="input" id="lokasi_temuan" name="lokasi_temuan" type="text" maxlength="150" placeholder="DSI Lantai 2" value="{{ old('lokasi_temuan', $isian['lokasi_temuan'] ?? '') }}" required>
                    @include('partials.icon', ['name' => 'pin'])
                </div>
                <p class="field-hint">Terisi otomatis dari peta di atas. Tambahkan detail seperti lantai atau ruang.</p>
            </div>

            <div class="field">
                <label class="field-label" for="tanggal_temu">Tanggal Ditemukan</label>
                <div class="input-icon">
                    <input class="input" id="tanggal_temu" name="tanggal_temu" type="date" max="{{ now()->toDateString() }}" value="{{ old('tanggal_temu', $isian['tanggal_temu'] ?? now()->toDateString()) }}" data-date-input>
                    @include('partials.icon', ['name' => 'calendar'])
                </div>
            </div>

            <div class="field">
                <label class="field-label" for="deskripsi">Deskripsi Singkat (opsional)</label>
                <textarea class="input" id="deskripsi" name="deskripsi" rows="3" maxlength="1000" placeholder="Contoh: ditemukan di bawah meja paling belakang">{{ old('deskripsi', $isian['deskripsi'] ?? '') }}</textarea>
            </div>

            <fieldset class="field temuan-fieldset">
                <legend class="field-label">Pertanyaan Verifikasi <span class="required">*</span></legend>
                <p class="field-hint">Buat 2 pertanyaan tentang ciri yang <strong>tidak terlihat di foto</strong>. Pemilik harus menjawabnya dengan benar sebelum bisa mengklaim.</p>
                @foreach ([0 => ['Apa merek barang ini?', 'Lenovo'], 1 => ['Apa isi di dalamnya?', 'Kartu mahasiswa']] as $i => [$contohTanya, $contohJawab])
                    <div class="temuan-question">
                        <label class="field-label" for="pertanyaan_{{ $i + 1 }}">Pertanyaan {{ $i + 1 }}</label>
                        <input class="input" id="pertanyaan_{{ $i + 1 }}" name="pertanyaan[]" type="text" maxlength="255" placeholder="Contoh: {{ $contohTanya }}" value="{{ $pertanyaanLama[$i] ?? '' }}" required>
                        <label class="field-label" for="jawaban_{{ $i + 1 }}">Jawaban</label>
                        <input class="input" id="jawaban_{{ $i + 1 }}" name="jawaban[]" type="text" maxlength="255" placeholder="Contoh: {{ $contohJawab }}" value="{{ $jawabanLama[$i] ?? '' }}" required>
                    </div>
                @endforeach
            </fieldset>

            <button class="button button-blue button-block button-with-icon temuan-submit" type="submit">
                Lanjut @include('partials.icon', ['name' => 'arrow-right'])
            </button>
        </form>
    </main>

    @include('partials.bottom-nav', ['active' => 'laporan'])
@endsection
