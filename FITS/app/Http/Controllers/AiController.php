<?php

namespace App\Http\Controllers;

use App\Models\HasilKecocokan;
use App\Models\LaporanTemuan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * ai_controller (CDR Gambar 2.2)
 * Use case: Menelusuri dan Mencari Barang Temuan dengan AI / AI Assist (FR-12, FR-13)
 * PIC: Athallah Hilman Hilalazka
 *
 * Pengguna mencari dengan foto. Computer vision mengenali jenis dan warna barang di browser
 * (public/js/pages/ai-filter.js), jadi foto tidak dikirim ke server.
 * Di sini jenis dan warna itu dicocokkan dengan laporan barang temuan.
 */
class AiController extends Controller
{
    /**
     * Barang dengan skor di bawah ini tidak ditampilkan.
     */
    private const SKOR_MINIMAL = 30;

    /**
     * Kata umum yang tidak dipakai untuk mencocokkan.
     */
    private const KATA_UMUM = ['dan', 'yang', 'di', 'ke', 'dari', 'ada', 'warna', 'dengan', 'untuk', 'lt', 'lantai'];

    /**
     * Kata yang artinya sama, supaya "HP" juga cocok dengan "handphone" atau "ponsel".
     */
    private const SINONIM = [
        ['hp', 'handphone', 'ponsel', 'smartphone', 'hape'],
        ['charger', 'casan', 'cas', 'adaptor'],
        ['tas', 'ransel', 'backpack', 'totebag'],
        ['botol', 'tumbler'],
        ['headphone', 'headset', 'earphone'],
        ['tws', 'airpods', 'earbuds'],
        ['jaket', 'hoodie'],
        ['baju', 'kaos', 'kemeja'],
        ['pulpen', 'bolpoin', 'pena'],
        ['kartu', 'ktm', 'ktp', 'atm'],
        ['perhiasan', 'cincin', 'gelang', 'kalung'],
        ['coklat', 'cokelat'],
        ['oranye', 'orange', 'jingga'],
        ['silver', 'perak'],
        ['emas', 'gold'],
    ];

    /**
     * CDR: create(): view
     * Halaman AI Filter (cari dengan foto).
     */
    public function create(): View
    {
        return view('barang-temuan.ai-filter');
    }

    /**
     * CDR: cari(kriteria: array, id_pengguna: int): view
     * Jenis dan warna dari foto dikirim: hitung kecocokan dengan semua barang temuan yang belum diklaim,
     * simpan ke tabel hasil_kecocokan, lalu tampilkan halaman hasil.
     */
    public function cari(Request $request): RedirectResponse
    {
        $kriteria = $request->validate([
            'jenis' => 'required|max:50',
            'ciri' => 'required|max:100', // warna
        ], $this->pesan_validasi());

        $daftarTemuan = LaporanTemuan::with(['laporan.kategori'])
            ->where('status_klaim', 'Belum Diklaim')
            ->get();

        $hasil = [];
        foreach ($daftarTemuan as $temuan) {
            $skor = $this->hitung_kecocokan($kriteria, $temuan);

            if ($skor >= self::SKOR_MINIMAL) {
                $hasil[] = ['id_laporan_temuan' => $temuan->id_laporan, 'persentase_kecocokan' => $skor];
            }
        }

        // Simpan hasil pencarian terbaru (hasil pencarian sebelumnya diganti).
        $idPengguna = $this->id_pengguna();
        DB::transaction(function () use ($kriteria, $hasil, $idPengguna) {
            HasilKecocokan::where('id_pengguna', $idPengguna)->delete();

            foreach ($hasil as $item) {
                HasilKecocokan::create($item + [
                    'id_pengguna' => $idPengguna,
                    'kriteria' => $kriteria['jenis'].'; '.$kriteria['ciri'],
                ]);
            }
        });

        return redirect()->route('hasil-kecocokan');
    }

    /**
     * Tambahan (di luar CDR): halaman hasil kecocokan, urut dari persentase tertinggi.
     */
    public function hasil(): View
    {
        $hasil = HasilKecocokan::with(['laporanTemuan.laporan.foto'])
            ->where('id_pengguna', $this->id_pengguna())
            ->orderByDesc('persentase_kecocokan')
            ->take(10)
            ->get()
            ->map(fn (HasilKecocokan $item) => $this->sembunyikan_info_lengkap($item));

        return view('barang-temuan.hasil-kecocokan', ['hasil' => $hasil]);
    }

    /**
     * CDR: hitung_kecocokan(kriteria: array, temuan: laporan_temuan): float
     * Skor 0-100: jenis barang 60, ciri (warna) 40.
     *
     * @param  array{jenis: string, ciri: string}  $kriteria
     */
    public function hitung_kecocokan(array $kriteria, LaporanTemuan $temuan): float
    {
        $laporan = $temuan->laporan;
        $teksBarang = $laporan->nama_barang.' '.$laporan->deskripsi.' '.$laporan->kategori?->nama_kategori;

        // Warna yang sama saja tidak cukup, jenis barangnya harus cocok.
        $porsiJenis = $this->porsi_kata_cocok($kriteria['jenis'], $teksBarang);
        if ($porsiJenis == 0) {
            return 0;
        }

        return round(60 * $porsiJenis + 40 * $this->porsi_kata_cocok($kriteria['ciri'], $teksBarang), 2);
    }

    /**
     * Berapa bagian kata dari $kalimat yang muncul di $teks (0 sampai 1).
     */
    private function porsi_kata_cocok(string $kalimat, ?string $teks): float
    {
        $kata = $this->pecah_kata($kalimat);
        if (! $kata) {
            return 0;
        }

        $cocok = array_filter($kata, fn ($k) => $this->ada_di_teks($k, Str::lower($teks ?? '')));

        return count($cocok) / count($kata);
    }

    /**
     * Apakah kata (atau sinonimnya) ada di teks. Kata pendek seperti "hp" dan "tas" harus sama
     * persis supaya tidak cocok dengan "kertas"; kata lain boleh berimbuhan ("dompetnya").
     */
    private function ada_di_teks(string $kata, string $teks): bool
    {
        foreach ($this->sinonim($kata) as $k) {
            $pola = strlen($k) <= 3 ? '/\b'.$k.'\b/' : '/\b'.$k.'/';
            if (preg_match($pola, $teks)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function sinonim(string $kata): array
    {
        foreach (self::SINONIM as $kelompok) {
            if (in_array($kata, $kelompok, true)) {
                return $kelompok;
            }
        }

        return [$kata];
    }

    /**
     * @return list<string>
     */
    private function pecah_kata(string $kalimat): array
    {
        $kata = preg_split('/[^a-z0-9]+/', Str::lower($kalimat), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter(
            array_unique($kata),
            fn ($k) => (strlen($k) >= 3 || $k === 'hp') && ! in_array($k, self::KATA_UMUM)
        ));
    }

    /**
     * Hanya info umum yang ditampilkan (deskripsi barang tidak ikut).
     *
     * @return array<string, mixed>
     */
    private function sembunyikan_info_lengkap(HasilKecocokan $item): array
    {
        $temuan = $item->laporanTemuan;

        return [
            'id' => $temuan->id_laporan,
            'nama' => $temuan->laporan->nama_barang,
            'lokasi' => $temuan->lokasi_temuan,
            'tanggal' => $this->tanggal($temuan->tanggal_temu),
            'persen' => (int) round($item->persentase_kecocokan),
            'foto' => $temuan->laporan->urlFoto(),
        ];
    }
}
