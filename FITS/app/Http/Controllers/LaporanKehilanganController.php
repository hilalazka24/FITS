<?php

namespace App\Http\Controllers;

use App\Models\KategoriBarang;
use App\Models\Laporan;
use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * laporan_kehilangan_controller (CDR Gambar 2.2)
 * Use case: Melaporkan Kehilangan + Melampirkan foto barang (FR-05 - FR-09)
 * PIC: Adelia Maritza Rani
 */
class LaporanKehilanganController extends Controller
{
    /**
     * CDR: create(): view
     * Langkah 1: form data barang yang hilang. Pilihan kategori diambil dari tabel kategori_barang.
     */
    public function create(): View
    {
        return view('kehilangan.lapor-kehilangan', [
            'kategori' => KategoriBarang::orderBy('id_kategori')->get(),
        ]);
    }

    /**
     * CDR: validasi_langkah_pertama(data: array): array
     * Langkah 1 dikirim: periksa isian, simpan sementara di session, lalu buka langkah 2.
     */
    public function validasi_langkah_pertama(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'foto' => 'nullable|image|max:5120',
            'nama_barang' => 'required|max:100',
            'id_kategori' => 'required|integer|exists:kategori_barang,id_kategori',
            'lokasi' => 'required|max:150',
            'tanggal_hilang' => 'nullable|date|before_or_equal:today',
        ], $this->pesan_validasi(), ['id_kategori' => 'Kategori']);

        if ($request->hasFile('foto')) {
            // Foto disimpan di storage/app/public/foto-barang
            $data['foto'] = $request->file('foto')->store('foto-barang', 'public');
        }

        session(['kehilangan' => $data]);

        return redirect()->route('kirim-laporan-kehilangan');
    }

    /**
     * Tambahan (di luar CDR): langkah 2, form deskripsi dan pertanyaan verifikasi.
     */
    public function detail(): RedirectResponse|View
    {
        if (! session()->has('kehilangan')) {
            return redirect()->route('lapor-kehilangan');
        }

        return view('kehilangan.kirim-laporan-kehilangan');
    }

    /**
     * CDR: store(data: array, id_pengguna: int): view
     * Langkah 2 dikirim: simpan laporan, pertanyaan verifikasi, foto, dan riwayat ke database.
     */
    public function store(Request $request): RedirectResponse
    {
        $langkah1 = session('kehilangan');
        if (! $langkah1) {
            return redirect()->route('lapor-kehilangan');
        }

        $request->validate([
            'deskripsi' => 'nullable|max:1000',
            'pertanyaan.*' => 'nullable|max:255',
            'jawaban.*' => 'nullable|max:255',
        ], $this->pesan_validasi());

        $pertanyaan = $this->pasangkan_pertanyaan($request->input('pertanyaan', []), $request->input('jawaban', []));
        $idPengguna = $this->id_pengguna();
        $urlFoto = ! empty($langkah1['foto']) ? $this->unggah_foto_ke_supabase($langkah1['foto']) : null;

        // Semua tabel diisi sekaligus; jika satu gagal, semuanya dibatalkan.
        $laporan = DB::transaction(function () use ($langkah1, $request, $pertanyaan, $idPengguna, $urlFoto) {
            $laporan = Laporan::create([
                'nomor_laporan' => $this->buat_nomor_laporan(),
                'id_pengguna' => $idPengguna,
                'id_kategori' => $langkah1['id_kategori'],
                'jenis' => 'kehilangan',
                'nama_barang' => $langkah1['nama_barang'],
                'deskripsi' => $request->deskripsi,
                'status' => 'Aktif',
                'tanggal_dibuat' => now(),
            ]);

            $laporan->kehilangan()->create([
                'tanggal_hilang' => $langkah1['tanggal_hilang'] ?? now()->toDateString(),
                'lokasi_kehilangan' => $langkah1['lokasi'],
            ]);

            if ($urlFoto) {
                $laporan->foto()->create(['url_foto' => $urlFoto]);
            }

            foreach ($pertanyaan as $item) {
                $laporan->pertanyaan()->create($item);
            }

            $laporan->riwayat()->create(['status' => 'Laporan Dikirim', 'waktu' => now()]);

            Notifikasi::kirim($idPengguna, 'Laporan kehilangan dikirim',
                'Laporan "'.$laporan->nama_barang.'" sudah aktif. Kami kabari jika ada barang temuan yang cocok.');

            return $laporan;
        });

        // Salinan sementara di laptop tidak diperlukan lagi setelah foto ada di Supabase.
        if ($urlFoto && $urlFoto !== $langkah1['foto']) {
            Storage::disk('public')->delete($langkah1['foto']);
        }

        session()->forget('kehilangan');

        return redirect()->route('laporan-kehilangan-berhasil', $laporan->id_laporan);
    }

    /**
     * Tambahan (di luar CDR): halaman berhasil berisi nomor laporan (FR-07).
     */
    public function berhasil(int $idLaporan): View
    {
        $laporan = Laporan::where('jenis', 'kehilangan')
            ->where('id_pengguna', $this->id_pengguna())
            ->findOrFail($idLaporan);

        return view('kehilangan.laporan-kehilangan-berhasil', [
            'nomorLaporan' => '#'.$laporan->nomor_laporan,
            'dibuat' => $this->tanggal($laporan->tanggal_dibuat),
        ]);
    }

    /**
     * CDR: buat_nomor_laporan(): string
     * Nomor laporan kehilangan, contoh: FITS-K-2026-0002
     */
    public function buat_nomor_laporan(): string
    {
        $awalan = 'FITS-K-'.now()->year.'-';
        $terakhir = Laporan::where('nomor_laporan', 'like', $awalan.'%')->max('nomor_laporan');
        $urutan = $terakhir ? (int) substr($terakhir, strlen($awalan)) + 1 : 1;

        return $awalan.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}
