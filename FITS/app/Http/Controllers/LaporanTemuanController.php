<?php

namespace App\Http\Controllers;

use App\Models\KategoriBarang;
use App\Models\Laporan;
use App\Models\LokasiPenyerahan;
use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * laporan_temuan_controller (CDR Gambar 2.2)
 * Use case: Melaporkan Temuan + Melampirkan foto barang (FR-03, FR-04, FR-08, FR-09)
 * PIC: Ahmad 'Aaqila Akbar
 */
class LaporanTemuanController extends Controller
{
    /**
     * CDR: create(): view
     * Langkah 1: halaman ambil/unggah foto barang.
     */
    public function create(): View
    {
        $foto = session('temuan.foto');

        // Jika foto sudah diunggah, tampilkan halaman dengan pratinjau foto dan tombol Lanjut aktif.
        $halaman = $foto ? 'temuan.unggah-foto-laporan-temuan' : 'temuan.lapor-temuan';

        return view($halaman, ['foto' => $foto ? 'storage/'.$foto : null]);
    }

    /**
     * CDR: unggah_foto(file: uploaded_file): string
     * Langkah 1 dikirim: foto dari kamera atau galeri disimpan di storage/app/public/foto-barang.
     */
    public function unggah_foto(Request $request): RedirectResponse
    {
        $request->validate(['foto' => 'required|image|max:5120'], $this->pesan_validasi());

        // Hapus foto lama jika pengguna mengganti foto.
        if (session('temuan.foto')) {
            Storage::disk('public')->delete(session('temuan.foto'));
        }

        session(['temuan.foto' => $request->file('foto')->store('foto-barang', 'public')]);

        return redirect()->route('unggah-foto-laporan-temuan');
    }

    /**
     * Tambahan (formDetail() di sequence diagram 5.3.c): langkah 2, form detail barang.
     * Pilihan kategori diambil dari tabel kategori_barang.
     */
    public function form_detail(): RedirectResponse|View
    {
        if (! session('temuan.foto')) {
            return redirect()->route('lapor-temuan');
        }

        return view('temuan.detail-laporan-temuan', [
            'kategori' => KategoriBarang::orderBy('id_kategori')->get(),
            'isian' => session('temuan.detail', []),
        ]);
    }

    /**
     * CDR: ringkasan(data: array): view
     * POST: periksa isian langkah 2 lalu simpan sementara di session.
     * GET : tampilkan ringkasan laporan dan pos penyerahan terdekat (FR-04).
     */
    public function ringkasan(Request $request): RedirectResponse|View
    {
        if ($request->isMethod('post')) {
            $data = $request->validate([
                'nama_barang' => 'required|max:100',
                'id_kategori' => 'required|integer|exists:kategori_barang,id_kategori',
                'lokasi_temuan' => 'required|max:150',
                'tanggal_temu' => 'nullable|date|before_or_equal:today',
                'deskripsi' => 'nullable|max:1000',
                'pertanyaan' => 'array',
                'pertanyaan.*' => 'nullable|max:255',
                'jawaban' => 'array',
                'jawaban.*' => 'nullable|max:255',
            ], $this->pesan_validasi(), ['id_kategori' => 'Kategori', 'lokasi_temuan' => 'Lokasi penemuan']);

            // Pertanyaan verifikasi untuk calon pemilik (dicocokkan oleh KlaimController).
            $this->pasangkan_pertanyaan($data['pertanyaan'] ?? [], $data['jawaban'] ?? []);

            session(['temuan.detail' => $data]);

            return redirect()->route('kirim-laporan');
        }

        $foto = session('temuan.foto');
        $isian = session('temuan.detail');
        if (! $foto || ! $isian) {
            return redirect()->route('lapor-temuan');
        }

        $pos = $this->tentukan_pos_terdekat($isian['lokasi_temuan']);

        return view('temuan.kirim-laporan', [
            'barang' => [
                'nama' => $isian['nama_barang'],
                'lokasi' => $isian['lokasi_temuan'],
                'waktu' => $this->tanggal(! empty($isian['tanggal_temu']) ? now()->parse($isian['tanggal_temu']) : now()),
                'kategori' => KategoriBarang::find($isian['id_kategori'])?->nama_kategori ?? '-',
                'foto' => 'storage/'.$foto,
            ],
            'pos' => [
                'nama' => $pos?->nama_pos ?? 'Belum ada pos',
                'jarak' => $pos?->gedung ?? '-',
                'jam' => $pos?->jam_operasional ?? '-',
                'telepon' => $pos?->kontak_petugas ?? '-',
            ],
        ]);
    }

    /**
     * CDR: tentukan_pos_terdekat(lokasi: string): lokasi_penyerahan
     * Cari pos yang nama gedungnya disebut di lokasi temuan. Jika tidak ada, pakai pos pertama.
     */
    public function tentukan_pos_terdekat(string $lokasi): ?LokasiPenyerahan
    {
        $semuaPos = LokasiPenyerahan::orderBy('id_lokasi')->get();

        foreach ($semuaPos as $pos) {
            $kata = Str::of($pos->gedung.' '.$pos->nama_pos)->lower()
                ->replace(['gedung', 'pos', 'drop-off', '(', ')'], ' ')
                ->squish()->explode(' ');

            foreach ($kata as $k) {
                if (strlen($k) >= 3 && Str::contains($lokasi, $k, true)) {
                    return $pos;
                }
            }
        }

        return $semuaPos->first();
    }

    /**
     * CDR: store(data: array, id_pengguna: int): view
     * Tombol "Kirim Laporan": simpan laporan, foto, pertanyaan verifikasi, dan riwayat ke database.
     */
    public function store(): RedirectResponse
    {
        $foto = session('temuan.foto');
        $isian = session('temuan.detail');
        if (! $foto || ! $isian) {
            return redirect()->route('lapor-temuan');
        }

        $idPengguna = $this->id_pengguna();
        $pertanyaan = $this->pasangkan_pertanyaan($isian['pertanyaan'] ?? [], $isian['jawaban'] ?? []);
        $urlFoto = $this->unggah_foto_ke_supabase($foto);

        $laporan = DB::transaction(function () use ($urlFoto, $isian, $idPengguna, $pertanyaan) {
            $pos = $this->tentukan_pos_terdekat($isian['lokasi_temuan']);

            $laporan = Laporan::create([
                'nomor_laporan' => $this->buat_nomor_laporan(),
                'id_pengguna' => $idPengguna,
                'id_kategori' => $isian['id_kategori'],
                'jenis' => 'temuan',
                'nama_barang' => $isian['nama_barang'],
                'deskripsi' => $isian['deskripsi'] ?? null,
                'status' => 'Aktif',
                'tanggal_dibuat' => now(),
            ]);

            $laporan->temuan()->create([
                'tanggal_temu' => $isian['tanggal_temu'] ?? now()->toDateString(),
                'lokasi_temuan' => $isian['lokasi_temuan'],
                'id_lokasi_penyerahan' => $pos?->id_lokasi,
                'status_klaim' => 'Belum Diklaim',
            ]);

            $laporan->foto()->create(['url_foto' => $urlFoto]);

            foreach ($pertanyaan as $item) {
                $laporan->pertanyaan()->create($item);
            }

            $laporan->riwayat()->create([
                'status' => 'Laporan Dikirim',
                'waktu' => now(),
                'keterangan' => $pos ? 'Serahkan barang ke '.$pos->nama_pos : null,
            ]);

            Notifikasi::kirim($idPengguna, 'Laporan temuan dikirim',
                'Terima kasih! Serahkan "'.$laporan->nama_barang.'" ke '.($pos?->nama_pos ?? 'pos drop-off').'.');

            return $laporan;
        });

        // Salinan sementara di laptop tidak diperlukan lagi setelah foto ada di Supabase.
        if ($urlFoto !== $foto) {
            Storage::disk('public')->delete($foto);
        }

        session()->forget('temuan');

        return redirect()->route('laporan-terkirim', $laporan->id_laporan);
    }

    /**
     * Tambahan (di luar CDR): halaman "Laporan Terkirim".
     */
    public function terkirim(int $idLaporan): View
    {
        $laporan = Laporan::with('temuan.lokasiPenyerahan')
            ->where('jenis', 'temuan')
            ->where('id_pengguna', $this->id_pengguna())
            ->findOrFail($idLaporan);

        return view('temuan.laporan-terkirim', [
            'ringkasan' => [
                'ID Laporan' => '#'.$laporan->nomor_laporan,
                'Barang' => $laporan->nama_barang,
                'Lokasi Temuan' => $laporan->temuan->lokasi_temuan,
                'Disimpan oleh' => 'Kamu (sementara)',
            ],
            'namaPos' => $laporan->temuan->lokasiPenyerahan?->nama_pos ?? 'pos drop-off terdekat',
        ]);
    }

    /**
     * Tambahan (di luar CDR): peta pos penyerahan.
     * Tanpa id: pos yang disarankan untuk laporan yang sedang dibuat.
     */
    public function pos_penyerahan(?int $idLokasi = null): View
    {
        if ($idLokasi) {
            $pos = LokasiPenyerahan::findOrFail($idLokasi);
        } elseif (session('temuan.detail')) {
            $pos = $this->tentukan_pos_terdekat(session('temuan.detail.lokasi_temuan'));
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
                'peta' => 'https://www.google.com/maps/search/?api=1&query='.urlencode($pos->gedung.' ITS Surabaya'),
            ],
            // Tombol kembali: ke ringkasan jika sedang membuat laporan temuan.
            'kembali' => session('temuan.detail') ? route('kirim-laporan') : route('beranda'),
        ]);
    }

    /**
     * Nomor laporan temuan, contoh: FITS-T-2026-0002
     * (sequence diagram 5.3.c: buatNomorLaporan())
     */
    private function buat_nomor_laporan(): string
    {
        $awalan = 'FITS-T-'.now()->year.'-';
        $terakhir = Laporan::where('nomor_laporan', 'like', $awalan.'%')->max('nomor_laporan');
        $urutan = $terakhir ? (int) substr($terakhir, strlen($awalan)) + 1 : 1;

        return $awalan.str_pad((string) $urutan, 4, '0', STR_PAD_LEFT);
    }
}
