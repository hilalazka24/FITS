<?php

namespace App\Http\Controllers;

use App\Models\HasilKecocokan;
use App\Models\KategoriBarang;
use App\Models\Laporan;
use App\Models\LaporanTemuan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * temuan_controller (CDR Gambar 2.2)
 * Use case: Menelusuri dan Mencari Barang Temuan berdasarkan Kategori (FR-10, FR-11)
 *           dan Melihat Detail Barang Temuan (FR-14)
 * PIC: Athallah Hilman Hilalazka
 *
 * Semua pilihan kategori dan lokasi diambil dari database (kategori_barang dan laporan_temuan).
 */
class TemuanController extends Controller
{
    /**
     * Jumlah pilihan lokasi yang ditampilkan di halaman filter.
     */
    private const JUMLAH_PILIHAN_LOKASI = 8;

    /**
     * CDR: index(kata_kunci: string): view
     * Daftar barang temuan. Contoh alamat: /barang-temuan?q=charger&kategori=3
     */
    public function index(Request $request): View
    {
        $kataKunci = trim((string) $request->query('q', ''));
        $semuaKategori = KategoriBarang::orderBy('id_kategori')->get();
        $kategoriAktif = $semuaKategori->firstWhere('id_kategori', (int) $request->query('kategori'));

        $query = Laporan::with(['temuan', 'foto'])
            ->where('jenis', 'temuan')
            ->orderByDesc('tanggal_dibuat');

        if ($kataKunci !== '') {
            $this->cari_teks($query, 'nama_barang', $kataKunci);
        }

        if ($kategoriAktif) {
            $query->where('id_kategori', $kategoriAktif->id_kategori);
        }

        $barang = $query->get()->map(fn (Laporan $laporan) => [
            'id' => $laporan->id_laporan,
            'nama' => $laporan->nama_barang,
            'lokasi' => $laporan->temuan?->lokasi_temuan ?? '-',
            'tanggal' => $this->tanggal($laporan->temuan?->tanggal_temu),
            'status' => $laporan->status === 'Selesai' ? 'Selesai' : 'Diverifikasi',
            'diklaim' => $laporan->temuan?->status_klaim === 'Sudah Diklaim',
            'foto' => $laporan->urlFoto(),
        ]);

        return view('barang-temuan.barang-temuan', [
            'kategori' => $semuaKategori,
            'aktif' => $kategoriAktif?->id_kategori,
            'kataKunci' => $kataKunci,
            'barang' => $barang,
        ]);
    }

    /**
     * CDR: form_filter(): view
     * Halaman filter. Pilihan yang sudah dipilih sebelumnya tetap tercentang.
     */
    public function form_filter(Request $request): View
    {
        return view('barang-temuan.filter-barang-temuan', [
            'kategori' => KategoriBarang::orderBy('id_kategori')->get(),
            'lokasi' => $this->pilihan_lokasi(),
            'terpilihKategori' => (int) $request->query('kategori'),
            'terpilihLokasi' => (array) $request->query('lokasi', []),
            'terpilihStatus' => $request->query('status', 'belum'),
            'dari' => $request->query('dari'),
            'sampai' => $request->query('sampai'),
        ]);
    }

    /**
     * CDR: filter(kriteria: array): view
     * Hasil filter / pencarian. Kriteria dari alamat: ?q=&kategori=&lokasi[]=&dari=&sampai=&status=
     */
    public function filter(Request $request): View
    {
        $kriteria = $request->validate([
            'q' => 'nullable|max:100',
            'kategori' => 'nullable|integer',
            'lokasi' => 'nullable|array',
            'lokasi.*' => 'max:150',
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date',
            'status' => 'nullable|in:belum,sudah',
        ], $this->pesan_validasi());

        $query = LaporanTemuan::with(['laporan.foto'])->orderByDesc('tanggal_temu');

        if (! empty($kriteria['q'])) {
            $query->whereHas('laporan', fn (Builder $q) => $this->cari_teks($q, 'nama_barang', $kriteria['q']));
        }

        if (! empty($kriteria['kategori'])) {
            $query->whereHas('laporan', fn (Builder $q) => $q->where('id_kategori', $kriteria['kategori']));
        }

        if (! empty($kriteria['lokasi'])) {
            // Cocok jika lokasi temuan memuat salah satu lokasi yang dipilih.
            $query->where(function (Builder $q) use ($kriteria) {
                foreach ($kriteria['lokasi'] as $lokasi) {
                    $q->orWhere(fn (Builder $atau) => $this->cari_teks($atau, 'lokasi_temuan', $lokasi));
                }
            });
        }

        if (! empty($kriteria['dari'])) {
            $query->whereDate('tanggal_temu', '>=', $kriteria['dari']);
        }

        if (! empty($kriteria['sampai'])) {
            $query->whereDate('tanggal_temu', '<=', $kriteria['sampai']);
        }

        if (! empty($kriteria['status'])) {
            $query->where('status_klaim', $kriteria['status'] === 'sudah' ? 'Sudah Diklaim' : 'Belum Diklaim');
        }

        // Barang yang pernah dinilai cocok oleh AI Assist untuk pengguna ini.
        $idCocok = HasilKecocokan::where('id_pengguna', $this->id_pengguna())->pluck('id_laporan_temuan')->all();

        $hasil = $query->get()->map(fn (LaporanTemuan $temuan) => [
            'id' => $temuan->id_laporan,
            'nama' => $temuan->laporan->nama_barang,
            'lokasi' => $temuan->lokasi_temuan,
            'waktu' => $this->tanggal($temuan->tanggal_temu),
            'foto' => $temuan->laporan->urlFoto(),
            'cocok' => in_array($temuan->id_laporan, $idCocok),
            'diklaim' => $temuan->status_klaim === 'Sudah Diklaim',
        ]);

        return view('barang-temuan.hasil-filter-barang-temuan', [
            'hasil' => $hasil,
            'filterAktif' => $this->daftar_filter_aktif($request),
        ]);
    }

    /**
     * CDR: show(id_laporan: int): view
     * Detail satu barang temuan (sebelum mengajukan klaim).
     */
    public function show(int $idLaporan): View
    {
        $laporan = Laporan::with(['temuan.lokasiPenyerahan', 'kategori', 'foto'])
            ->where('jenis', 'temuan')
            ->findOrFail($idLaporan);

        return view('klaim.ajukan-verifikasi-klaim', ['barang' => $this->sembunyikan_info_lengkap($laporan)]);
    }

    /**
     * Hanya info umum yang ditampilkan (FR-14). Deskripsi dan ciri khusus disembunyikan
     * supaya tidak bisa dipakai orang lain untuk menjawab pertanyaan verifikasi.
     *
     * @return array<string, mixed>
     */
    private function sembunyikan_info_lengkap(Laporan $laporan): array
    {
        $temuan = $laporan->temuan;

        return [
            'id' => $laporan->id_laporan,
            'nama' => $laporan->nama_barang,
            'ditemukan' => $temuan->lokasi_temuan.' · '.$this->tanggal($temuan->tanggal_temu),
            'foto' => $laporan->urlFoto(),
            'diklaim' => $temuan->status_klaim === 'Sudah Diklaim',
            'detail' => [
                'Kategori' => $laporan->kategori->nama_kategori,
                'Lokasi' => $temuan->lokasi_temuan,
                'Disimpan di' => $temuan->lokasiPenyerahan?->nama_pos ?? '-',
            ],
        ];
    }

    /**
     * Pilihan lokasi di halaman filter: lokasi temuan yang paling sering muncul di database.
     *
     * @return list<string>
     */
    private function pilihan_lokasi(): array
    {
        return LaporanTemuan::query()
            ->select('lokasi_temuan', DB::raw('COUNT(*) as jumlah'))
            ->groupBy('lokasi_temuan')
            ->orderByDesc('jumlah')
            ->orderBy('lokasi_temuan')
            ->limit(self::JUMLAH_PILIHAN_LOKASI)
            ->pluck('lokasi_temuan')
            ->all();
    }

    /**
     * Pencarian teks tanpa membedakan huruf besar/kecil (berjalan di PostgreSQL maupun SQLite).
     */
    private function cari_teks(Builder $query, string $kolom, string $teks): Builder
    {
        return $query->whereRaw('LOWER('.$kolom.') LIKE ?', ['%'.Str::lower($teks).'%']);
    }

    /**
     * Chip filter yang sedang dipakai. Klik chip = hapus filter itu.
     *
     * @return list<array{label: string, gelap: bool, hapus: string}>
     */
    private function daftar_filter_aktif(Request $request): array
    {
        $semua = $request->query();
        $chip = [];

        foreach (['q', 'kategori', 'dari', 'sampai', 'status'] as $kunci) {
            $nilai = $semua[$kunci] ?? null;
            if (! $nilai) {
                continue;
            }

            $label = match ($kunci) {
                'q' => '"'.$nilai.'"',
                'kategori' => KategoriBarang::find($nilai)?->nama_kategori ?? 'Kategori',
                'dari' => 'Dari '.$this->tanggal(now()->parse($nilai)),
                'sampai' => 'Sampai '.$this->tanggal(now()->parse($nilai)),
                'status' => $nilai === 'sudah' ? 'Sudah diklaim' : 'Belum diklaim',
            };

            $chip[] = [
                'label' => $label,
                'gelap' => $kunci === 'kategori',
                'hapus' => route('hasil-filter-barang-temuan', array_diff_key($semua, [$kunci => true])),
            ];
        }

        foreach ((array) ($semua['lokasi'] ?? []) as $lokasi) {
            $sisa = $semua;
            $sisa['lokasi'] = array_values(array_diff((array) $semua['lokasi'], [$lokasi]));

            $chip[] = [
                'label' => $lokasi,
                'gelap' => false,
                'hapus' => route('hasil-filter-barang-temuan', $sisa),
            ];
        }

        return $chip;
    }
}
