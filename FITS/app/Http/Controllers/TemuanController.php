<?php

namespace App\Http\Controllers;

use App\Models\HasilKecocokan;
use App\Models\KategoriBarang;
use App\Models\Laporan;
use App\Models\LaporanTemuan;
use Illuminate\Http\Request;

// Use case: Menelusuri dan Mencari Barang Temuan berdasarkan Kategori + Melihat Detail Barang Temuan
class TemuanController extends Controller
{
    // Tombol kategori di halaman => nama kategori di tabel kategori_barang.
    private const KATEGORI = [
        'elektronik' => 'Elektronik',
        'dompet-ktp' => 'Dompet/KTP',
        'kunci' => 'Kunci',
    ];

    // Pilihan lokasi di halaman filter (dicari di teks lokasi temuan).
    private const LOKASI = ['DSI', 'Tower 1', 'SCC', 'Masjid Manarul', 'Perpustakaan'];

    // Daftar barang temuan. Contoh alamat: /barang-temuan?kategori=kunci
    public function index(Request $request)
    {
        $aktif = $request->query('kategori', 'semua');

        $query = Laporan::with(['temuan', 'foto'])
            ->where('jenis', 'temuan')
            ->orderByDesc('tanggal_dibuat');

        if (isset(self::KATEGORI[$aktif])) {
            $query->whereHas('kategori', fn ($q) => $q->where('nama_kategori', self::KATEGORI[$aktif]));
        } elseif ($aktif === 'lainnya') {
            // "Lainnya" = semua kategori selain Elektronik, Dompet/KTP, dan Kunci
            $query->whereHas('kategori', fn ($q) => $q->whereNotIn('nama_kategori', self::KATEGORI));
        } else {
            $aktif = 'semua';
        }

        $barang = $query->get()->map(fn ($laporan) => [
            'id' => $laporan->id_laporan,
            'nama' => $laporan->nama_barang,
            'lokasi' => $laporan->temuan?->lokasi_temuan ?? '-',
            'tanggal' => $this->tanggal($laporan->temuan?->tanggal_temu),
            'status' => $laporan->status === 'Selesai' ? 'Selesai' : 'Diverifikasi',
            'diklaim' => $laporan->temuan?->status_klaim === 'Sudah Diklaim',
            'foto' => $laporan->urlFoto(),
        ]);

        return view('barang-temuan.barang-temuan', ['aktif' => $aktif, 'barang' => $barang]);
    }

    // Halaman filter. Pilihan yang sudah dipilih sebelumnya tetap tercentang.
    public function formFilter(Request $request)
    {
        return view('barang-temuan.filter-barang-temuan', [
            'kategori' => KategoriBarang::orderBy('id_kategori')->pluck('nama_kategori')->prepend('Semua'),
            'lokasi' => self::LOKASI,
            'terpilihKategori' => $request->query('kategori', 'Semua'),
            'terpilihLokasi' => (array) $request->query('lokasi', []),
            'terpilihStatus' => $request->query('status', 'belum'),
            'dari' => $request->query('dari'),
            'sampai' => $request->query('sampai'),
        ]);
    }

    // Hasil filter / pencarian. Kriteria dari alamat: ?q=&kategori=&lokasi[]=&dari=&sampai=&status=
    public function filter(Request $request)
    {
        $kriteria = $request->validate([
            'q' => 'nullable|max:100',
            'kategori' => 'nullable|max:50',
            'lokasi' => 'nullable|array',
            'lokasi.*' => 'max:50',
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date',
            'status' => 'nullable|in:belum,sudah',
        ], $this->pesanValidasi());

        $query = LaporanTemuan::with(['laporan.foto'])->orderByDesc('tanggal_temu');

        if (! empty($kriteria['q'])) {
            $query->whereHas('laporan', fn ($q) => $q->where('nama_barang', 'ilike', '%' . $kriteria['q'] . '%'));
        }

        if (! empty($kriteria['kategori']) && $kriteria['kategori'] !== 'Semua') {
            $query->whereHas('laporan.kategori', fn ($q) => $q->where('nama_kategori', $kriteria['kategori']));
        }

        if (! empty($kriteria['lokasi'])) {
            // Cocok jika lokasi temuan memuat salah satu lokasi yang dipilih.
            $query->where(function ($q) use ($kriteria) {
                foreach ($kriteria['lokasi'] as $lokasi) {
                    $q->orWhere('lokasi_temuan', 'ilike', '%' . $lokasi . '%');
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
        $idCocok = HasilKecocokan::where('id_pengguna', $this->idPengguna())->pluck('id_laporan_temuan')->all();

        $hasil = $query->get()->map(fn ($temuan) => [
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
            'filterAktif' => $this->daftarFilterAktif($request),
        ]);
    }

    // Detail satu barang temuan (sebelum mengajukan klaim).
    public function show($idLaporan = null)
    {
        if (! $idLaporan) {
            return redirect()->route('barang-temuan');
        }

        $laporan = Laporan::with(['temuan.lokasiPenyerahan', 'kategori', 'foto'])
            ->where('jenis', 'temuan')
            ->findOrFail($idLaporan);

        return view('klaim.ajukan-verifikasi-klaim', ['barang' => $this->sembunyikanInfoLengkap($laporan)]);
    }

    // Hanya info umum yang ditampilkan. Deskripsi dan ciri khusus disembunyikan
    // supaya tidak bisa dipakai orang lain untuk menjawab pertanyaan verifikasi.
    private function sembunyikanInfoLengkap(Laporan $laporan): array
    {
        $temuan = $laporan->temuan;

        return [
            'id' => $laporan->id_laporan,
            'nama' => $laporan->nama_barang,
            'ditemukan' => $temuan->lokasi_temuan . ' · ' . $this->tanggal($temuan->tanggal_temu),
            'foto' => $laporan->urlFoto(),
            'diklaim' => $temuan->status_klaim === 'Sudah Diklaim',
            'detail' => [
                'Kategori' => $laporan->kategori->nama_kategori,
                'Lokasi' => $temuan->lokasi_temuan,
                'Disimpan di' => $temuan->lokasiPenyerahan?->nama_pos ?? '-',
            ],
        ];
    }

    // Chip filter yang sedang dipakai. Klik chip = hapus filter itu.
    private function daftarFilterAktif(Request $request): array
    {
        $semua = $request->query();
        $chip = [];

        foreach (['q', 'kategori', 'dari', 'sampai', 'status'] as $kunci) {
            $nilai = $semua[$kunci] ?? null;
            if (! $nilai || $nilai === 'Semua') {
                continue;
            }

            $label = match ($kunci) {
                'q' => '"' . $nilai . '"',
                'dari' => 'Dari ' . $nilai,
                'sampai' => 'Sampai ' . $nilai,
                'status' => $nilai === 'sudah' ? 'Sudah diklaim' : 'Belum diklaim',
                default => $nilai,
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
