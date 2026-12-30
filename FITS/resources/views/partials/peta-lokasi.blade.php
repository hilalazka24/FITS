{{--
    Peta OpenStreetMap untuk memilih lokasi (dipakai Lapor Kehilangan dan Lapor Temuan).
    Ketuk peta atau tekan "Gunakan lokasi saya" -> kolom lokasi terisi nama tempat secara otomatis.
    Pakai: @include('partials.peta-lokasi', ['target' => 'id_input_lokasi'])
    Titik awal: kampus ITS Sukolilo.
--}}
@once
    @push('styles')
        <link rel="stylesheet" href="{{ asset('css/peta-lokasi.css') }}">
    @endpush
    @push('scripts')
        <script src="{{ asset('js/peta-lokasi.js') }}" defer></script>
    @endpush
@endonce

<div class="peta-lokasi" data-peta data-target="{{ $target }}" data-lat="-7.2820" data-lng="112.7950" data-zoom="16">
    <div class="peta-lokasi__kanvas" data-peta-kanvas tabindex="0" role="application"
         aria-label="Peta. Ketuk peta untuk memilih lokasi; panah untuk menggeser, plus atau minus untuk zoom, Enter untuk memilih titik tengah."></div>
    <div class="peta-lokasi__zoom">
        <button type="button" data-peta-zoom="1" aria-label="Perbesar peta">+</button>
        <button type="button" data-peta-zoom="-1" aria-label="Perkecil peta">&minus;</button>
    </div>
    <button class="peta-lokasi__gps" type="button" data-peta-gps>
        @include('partials.icon', ['name' => 'target']) <span data-peta-gps-label>Gunakan lokasi saya</span>
    </button>
    <span class="peta-lokasi__atribusi">&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a></span>
</div>
<p class="peta-lokasi__status" role="status" data-peta-status="{{ $target }}">Ketuk peta untuk menandai lokasi, atau tekan "Gunakan lokasi saya".</p>
