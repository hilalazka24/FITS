<?php

namespace App\Http\Controllers;

use App\Models\KategoriBarang;
use App\Models\Laporan;
use App\Models\LokasiPenyerahan;
use App\Models\Notifikasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

// Use case: Melaporkan Temuan Barang
class LaporanTemuanController extends Controller
{
    // Langkah 1: halaman ambil/unggah foto barang.
    public function create()
    {
        $foto = session('temuan.foto');

        // Jika foto sudah diunggah, tampilkan halaman dengan pratinjau foto dan tombol Lanjut aktif.
        $halaman = $foto ? 'temuan.unggah-foto-laporan-temuan' : 'temuan.lapor-temuan';

        return view($halaman, ['foto' => $foto ? 'storage/' . $foto : null]);
    }

    // Langkah 1 dikirim: periksa foto lalu simpan di storage/app/public/foto-barang.
    public function unggahFoto(Request $request)
    {
        $this->validasiFoto($request);

        // Hapus foto lama jika pengguna mengganti foto.
        if (session('temuan.foto')) {
            Storage::disk('public')->delete(session('temuan.foto'));
        }

        session(['temuan.foto' => $request->file('foto')->store('foto-barang', 'public')]);

        return redirect()->route('unggah-foto-laporan-temuan');
    }

    // Langkah 2: form nama barang, kategori, lokasi, dan tanggal.
    public function detail()
    {
        if (! session('temuan.foto')) {
            return redirect()->route('lapor-temuan');
        }

        return view('temuan.detail-laporan-temuan', ['isian' => session('temuan.detail', [])]);
    }

    // Langkah 2 dikirim: periksa isian lalu simpan sementara di session.
    public function simpanDetail(Request $request)
    {
        session(['temuan.detail' => $this->validasiData($request)]);

        return redirect()->route('kirim-laporan');
    }

    // Langkah 3: ringkasan laporan dan pos drop-off yang disarankan.
    public function ringkasan()
    {
        $foto = session('temuan.foto');
        $isian = session('temuan.detail');
        if (! $foto || ! $isian) {
            return redirect()->route('lapor-temuan');
        }

        $pos = $this->cariPosTerdekat($isian['lokasi_temuan']);

        return view('temuan.kirim-laporan', [
            'barang' => [
                'nama' => $isian['nama_barang'],
                'lokasi' => $isian['lokasi_temuan'],
                'waktu' => $this->tanggal(isset($isian['tanggal_temu']) ? now()->parse($isian['tanggal_temu']) : now()),
                'kategori' => $isian['kategori'],
                'foto' => 'storage/' . $foto,
            ],
            'pos' => [
                'nama' => $pos?->nama_pos ?? 'Belum ada pos',
                'jarak' => $pos?->gedung ?? '-',
                'jam' => $pos?->jam_operasional ?? '-',
                'telepon' => $pos?->kontak_petugas ?? '-',
            ],
        ]);
    }

    // Tombol "Kirim Laporan": simpan semua data ke database.
    public function store()
    {
        $foto = session('temuan.foto');
        $isian = session('temuan.detail');
        if (! $foto || ! $isian) {
            return redirect()->route('lapor-temuan');
        }

        $laporan = DB::transaction(function () use ($foto, $isian) {
            $kategori = KategoriBarang::where('nama_kategori', $isian['kategori'])->firstOrFail();
            $pos = $this->cariPosTerdekat($isian['lokasi_temuan']);

            $laporan = Laporan::create([
                'nomor_laporan' => $this->buatNomorLaporan(),
                'id_pengguna' => $this->idPengguna(),
                'id_kategori' => $kategori->id_kategori,
                'jenis' => 'temuan',
                'nama_barang' => $isian['nama_barang'],
                'tanggal_dibuat' => now(),
            ]);

            $laporan->temuan()->create([
                'tanggal_temu' => $isian['tanggal_temu'] ?? now()->toDateString(),
                'lokasi_temuan' => $isian['lokasi_temuan'],
                'id_lokasi_penyerahan' => $pos?->id_lokasi,
            ]);

            $laporan->foto()->create(['url_foto' => $foto]);

            $laporan->riwayat()->create([
                'status' => 'Laporan Dikirim',
                'waktu' => now(),
                'keterangan' => $pos ? 'Serahkan barang ke ' . $pos->nama_pos : null,
            ]);

            Notifikasi::kirim($this->idPengguna(), 'Laporan temuan dikirim',
                'Terima kasih! Serahkan "' . $laporan->nama_barang . '" ke ' . ($pos?->nama_pos ?? 'pos drop-off') . '.');

            return $laporan;
        });

        session()->forget('temuan');

        return redirect()->route('laporan-terkirim', $laporan->id_laporan);
    }

    // Halaman "Laporan Terkirim".
    public function terkirim($idLaporan)
    {
        $laporan = Laporan::with('temuan.lokasiPenyerahan')
            ->where('jenis', 'temuan')
            ->where('id_pengguna', $this->idPengguna())
            ->findOrFail($idLaporan);

        return view('temuan.laporan-terkirim', [
            'ringkasan' => [
                'ID Laporan' => '#' . $laporan->nomor_laporan,
                'Barang' => $laporan->nama_barang,
                'Lokasi Temuan' => $laporan->temuan->lokasi_temuan,
                'Disimpan oleh' => 'Kamu (sementara)',
            ],
            'namaPos' => $laporan->temuan->lokasiPenyerahan?->nama_pos ?? 'pos drop-off terdekat',
        ]);
    }

    // Peta pos drop-off. Tanpa id: pos yang disarankan untuk laporan yang sedang dibuat.
    public function posPenyerahan($idLokasi = null)
    {
        if ($idLokasi) {
            $pos = LokasiPenyerahan::findOrFail($idLokasi);
        } elseif (session('temuan.detail')) {
            $pos = $this->cariPosTerdekat(session('temuan.detail.lokasi_temuan'));
        } else {
            $pos = LokasiPenyerahan::orderBy('id_lokasi')->firstOrFail();
        }

        return view('temuan.peta-pos-penyerahan-barang', [
            'pos' => [
                'nama' => $pos->nama_pos,
                'jarak' => $pos->gedung,
                'jam' => $pos->jam_operasional,
                'kontak' => $pos->kontak_petugas ?? '-',
                'status' => 'Menerima Barang',
                'peta' => 'https://www.google.com/maps/search/?api=1&query=' . urlencode($pos->gedung . ' ITS Surabaya'),
            ],
            // Tombol kembali: ke ringkasan jika sedang membuat laporan temuan.
            'kembali' => session('temuan.detail') ? route('kirim-laporan') : route('beranda'),
        ]);
    }

    // Foto wajib berupa gambar, maksimal 5 MB.
    private function validasiFoto(Request $request): void
    {
        $request->validate(['foto' => 'required|image|max:5120'], $this->pesanValidasi());
    }

    // Periksa isian langkah 2.
    private function validasiData(Request $request): array
    {
        return $request->validate([
            'nama_barang' => 'required|max:100',
            'kategori' => 'required|exists:kategori_barang,nama_kategori',
            'lokasi_temuan' => 'required|max:150',
            'tanggal_temu' => 'nullable|date|before_or_equal:today',
        ], $this->pesanValidasi());
    }

    // Cari pos yang nama gedungnya disebut di lokasi temuan. Jika tidak ada, pakai pos pertama.
    private function cariPosTerdekat(string $lokasiTemuan): ?LokasiPenyerahan
    {
        $semuaPos = LokasiPenyerahan::orderBy('id_lokasi')->get();

        foreach ($semuaPos as $pos) {
            $kata = Str::of($pos->gedung)->lower()->replace(['gedung', '(', ')'], '')->squish()->explode(' ');

            foreach ($kata as $k) {
                if (strlen($k) >= 3 && Str::contains($lokasiTemuan, $k, true)) {
                    return $pos;
                }
            }
        }

        return $semuaPos->first();
    }

    // Nomor laporan temuan, contoh: FITS-T-2026-0002
    private function buatNomorLaporan(): string
    {
        $awalan = 'FITS-T-' . now()->year . '-';
        $urutan = Laporan::where('nomor_laporan', 'like', $awalan . '%')->count() + 1;

        return $awalan . str_pad($urutan, 4, '0', STR_PAD_LEFT);
    }
}
