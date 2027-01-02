{{-- Pesan kesalahan dari controller (validasi gagal atau proses ditolak). --}}
@if ($errors->any())
    <div class="alert alert-danger">
        @include('partials.icon', ['name' => 'info'])
        <div>
            @foreach ($errors->all() as $pesan)
                <p>{{ $pesan }}</p>
            @endforeach
        </div>
    </div>
@endif
