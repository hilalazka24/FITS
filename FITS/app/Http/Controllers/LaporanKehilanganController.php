<?php

namespace App\Http\Controllers;

use App\Models\KategoriBarang;
use App\Models\Laporan;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Use case: Melaporkan Kehilangan Barang
class LaporanKehilanganController extends Controller
{
    // Langkah 1: tampilkan form data barang yang hilang.
    public function create()
    {
        return view('kehilangan.lapor-kehilangan');
    }

    // Langkah 1 dikirim: periksa isian, simpan sementara di session, lalu buka langkah 2.
    public function simpanLangkah1(Request $request)
    {
        $data = $this->validasiData($request);

        if ($request->hasFile('foto')) {
            // Foto disimpan di storage/app/public/foto-barang
            $data['foto'] = $request->file('foto')->store('foto-barang', 'public');
        }

        session(['kehilangan' => $data]);

        return redirect()->route('kirim-laporan-kehilangan');
    }

    // Langkah 2: tampilkan form deskripsi dan pertanyaan verifikasi.
    public function detail()
    {
        if (! session()->has('kehilangan')) {
            return redirect()->route('lapor-kehilangan');
        }

        return view('kehilangan.kirim-laporan-kehilangan');
    }

    // Langkah 2 dikirim: simpan laporan ke database.
    public function store(Request $request)
    {
        $langkah1 = session('kehilangan');
        if (! $langkah1) {
            return redirect()->route('lapor-kehilangan');
        }

        $request->validate([
            'deskripsi' => 'nullable|max:1000',
            'pertanyaan.*' => 'nullable|max:255',
            'jawaban.*' => 'nullable|max:255',
        ], $this->pesanValidasi());

        $pertanyaan = $this->validasiPertanyaan($request->input('pertanyaan', []), $request->input('jawaban', []));

        // Semua tabel diisi sekaligus; jika satu gagal, semuanya dibatalkan.
        $laporan = DB::transaction(function () use ($langkah1, $request, $pertanyaan) {
            $kategori = KategoriBarang::where('nama_kategori', $langkah1['kategori'])->firstOrFail();

            $laporan = Laporan::create([
                'nomor_laporan' => $this->buatNomorLaporan(),
                'id_pengguna' => $this->idPengguna(),
                'id_kategori' => $kategori->id_kategori,
                'jenis' => 'kehilangan',
                'nama_barang' => $langkah1['nama_barang'],
                'deskripsi' => $request->deskripsi,
                'tanggal_dibuat' => now(),
            ]);

            $laporan->kehilangan()->create([
                'tanggal_hilang' => $langkah1['tanggal_hilang'] ?? now()->toDateString(),
                'lokasi_kehilangan' => $langkah1['lokasi'],
            ]);

            if (! empty($langkah1['foto'])) {
                $laporan->foto()->create(['url_foto' => $langkah1['foto']]);
            }

            foreach ($pertanyaan as $item) {
                $laporan->pertanyaan()->create($item);
            }

            $laporan->riwayat()->create(['status' => 'Laporan Dikirim', 'waktu' => now()]);

            Notifikasi::kirim($this->idPengguna(), 'Laporan kehilangan dikirim',
                'Laporan "' . $laporan->nama_barang . '" sudah aktif. Kami kabari jika ada barang temuan yang cocok.');

            return $laporan;
        });

        session()->forget('kehilangan');

        return redirect()->route('laporan-kehilangan-berhasil', $laporan->id_laporan);
    }

    // Halaman berhasil: tampilkan nomor laporan dan masa aktif.
    public function berhasil($idLaporan)
    {
        $laporan = Laporan::where('jenis', 'kehilangan')
            ->where('id_pengguna', $this->idPengguna())
            ->findOrFail($idLaporan);

        $hari = Laporan::MASA_AKTIF_HARI;

        return view('kehilangan.laporan-kehilangan-berhasil', [
            'nomorLaporan' => '#' . $laporan->nomor_laporan,
            'aktifSampai' => $this->tanggal($laporan->tanggal_dibuat->copy()->addDays($hari)) . " ($hari hari)",
        ]);
    }

    // Periksa isian langkah 1.
    private function validasiData(Request $request): array
    {
        return $request->validate([
            'foto' => 'nullable|image|max:5120',
            'nama_barang' => 'required|max:100',
            'kategori' => 'required|exists:kategori_barang,nama_kategori',
            'lokasi' => 'required|max:150',
            'tanggal_hilang' => 'nullable|date|before_or_equal:today',
        ], $this->pesanValidasi());
    }

    // Pasangkan pertanyaan dengan jawabannya. Minimal 2 pertanyaan harus lengkap.
    private function validasiPertanyaan(array $pertanyaan, array $jawaban): array
    {
        $hasil = [];

        foreach ($pertanyaan as $i => $teks) {
            $teks = trim($teks ?? '');
            $isi = trim($jawaban[$i] ?? '');

            if ($teks === '' && $isi === '') {
                continue; // pertanyaan tambahan yang dikosongkan
            }

            if ($teks === '' || $isi === '') {
                throw ValidationException::withMessages([
                    'pertanyaan' => 'Pertanyaan ' . ($i + 1) . ' harus punya pertanyaan dan jawaban.',
                ]);
            }

            $hasil[] = ['pertanyaan' => $teks, 'jawaban' => $isi];
        }

        if (count($hasil) < 2) {
            throw ValidationException::withMessages([
                'pertanyaan' => 'Isi minimal 2 pertanyaan verifikasi beserta jawabannya.',
            ]);
        }

        return $hasil;
    }

    // Nomor laporan kehilangan, contoh: FITS-K-2026-0002
    private function buatNomorLaporan(): string
    {
        $awalan = 'FITS-K-' . now()->year . '-';
        $urutan = Laporan::where('nomor_laporan', 'like', $awalan . '%')->count() + 1;

        return $awalan . str_pad($urutan, 4, '0', STR_PAD_LEFT);
    }
}
