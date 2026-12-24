{{--
    Kotak kamera + tombol Galeri / Ambil Foto (langkah 1 lapor temuan).
    Parameter: siap = true jika foto sudah dipilih (tombol Lanjut aktif)
    Variabel $foto (dari LaporanTemuanController::create()) = alamat foto yang sudah diunggah.

    "Ambil Foto" membuka kamera langsung di halaman (public/js/pages/temuan.js).
    Jika browser tidak mengizinkan kamera, dipakai kamera bawaan HP (input capture) sebagai cadangan.
--}}
@include('partials.form-errors')

<div class="temuan-camera card" data-camera>
    <span class="temuan-camera__tag">Kamera</span>
    <img class="temuan-camera__preview" alt="Foto barang temuan" data-camera-preview @if (! empty($foto)) src="{{ asset($foto) }}" @else hidden @endif>
    <video class="temuan-camera__video" autoplay playsinline muted hidden data-camera-video></video>
    <div class="temuan-camera__empty" data-camera-empty @if (! empty($foto)) hidden @endif>
        <span class="temuan-camera__circle">@include('partials.icon', ['name' => 'camera'])</span>
        <p>Ambil foto barang yang kamu temukan.<br>Pastikan bentuk &amp; warna terlihat jelas.</p>
    </div>
    <div class="temuan-camera__controls" hidden data-camera-controls>
        <button class="temuan-camera__control" type="button" data-camera-close>Batal</button>
        <button class="temuan-camera__shutter" type="button" data-camera-shutter aria-label="Jepret foto"></button>
        <button class="temuan-camera__control" type="button" data-camera-switch>Ganti</button>
    </div>
</div>
<p class="temuan-camera__status" role="status" hidden data-camera-status></p>

{{-- Diproses oleh LaporanTemuanController::unggah_foto() --}}
<form action="{{ route('lapor-temuan.foto') }}" method="post" enctype="multipart/form-data" data-photo-form>
    @csrf
    {{-- Cadangan jika kamera di halaman tidak bisa dibuka: kamera bawaan HP. --}}
    <input type="file" name="foto" accept="image/*" capture="environment" hidden data-photo-input data-camera-fallback>

    <div class="temuan-camera-actions">
        <label class="button button-outline-blue button-with-icon">
            <input class="sr-only" type="file" name="foto" accept="image/*" data-photo-input>
            @include('partials.icon', ['name' => 'gallery']) Dari Galeri
        </label>
        <button class="button button-blue button-with-icon temuan-camera-shoot" type="button" data-camera-open>
            @include('partials.icon', ['name' => 'camera']) Ambil Foto
        </button>
    </div>
</form>

<div class="temuan-next">
    @if ($siap ?? false)
        <a class="button button-primary button-block button-caps" href="{{ route('detail-laporan-temuan') }}">Lanjut</a>
    @else
        <button class="button button-block button-caps" type="button" disabled>Lanjut</button>
    @endif
</div>
