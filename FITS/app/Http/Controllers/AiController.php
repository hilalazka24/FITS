<?php

namespace App\Http\Controllers;

use App\Models\HasilKecocokan;
use App\Models\LaporanTemuan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Use case: Menelusuri dan Mencari Barang Temuan dengan AI (AI Assist)
//
// Pencocokan memakai skor kata kunci dari deskripsi yang diisi pengguna
// (jenis, ciri, lokasi, tanggal). Belum memakai model AI/pengenalan foto.
class AiController extends Controller
{
    // Barang dengan skor di bawah ini tidak ditampilkan.
    private const SKOR_MINIMAL = 30;

    // Kata umum yang tidak dipakai untuk mencocokkan.
    private const KATA_UMUM = ['dan', 'yang', 'di', 'ke', 'dari', 'ada', 'warna', 'dengan', 'untuk', 'lt', 'lantai'];

    // Form AI Assist dikirim: hitung kecocokan dengan semua barang temuan yang belum diklaim.
    public function scan(Request $request)
    {
        $kriteria = $request->validate([
            'jenis' => 'required|max:50',
            'ciri' => 'required|max:100',
            'lokasi' => 'required|max:100',
            'tanggal' => 'required|date',
            'deskripsi' => 'nullable|max:255',
        ], $this->pesanValidasi());

        $daftarTemuan = LaporanTemuan::with(['laporan.kategori'])
            ->where('status_klaim', 'Belum Diklaim')
            ->get();

        $hasil = [];
        foreach ($daftarTemuan as $temuan) {
            $skor = $this->cocokkanDeskripsi($kriteria, $temuan);

            if ($skor >= self::SKOR_MINIMAL) {
                $hasil[] = ['id_laporan_temuan' => $temuan->id_laporan, 'persentase_kecocokan' => $skor];
            }
        }

        // Simpan hasil pencarian terbaru (hasil pencarian sebelumnya diganti).
        DB::transaction(function () use ($kriteria, $hasil) {
            HasilKecocokan::where('id_pengguna', $this->idPengguna())->delete();

            foreach ($hasil as $item) {
                HasilKecocokan::create($item + [
                    'id_pengguna' => $this->idPengguna(),
                    'kriteria' => Str::limit($kriteria['jenis'] . '; ' . $kriteria['ciri'] . '; ' . $kriteria['lokasi'], 250),
                ]);
            }
        });

        return redirect()->route('hasil-kecocokan');
    }

    // Halaman hasil kecocokan, urut dari persentase tertinggi.
    public function hasil()
    {
        $hasil = HasilKecocokan::with(['laporanTemuan.laporan.foto'])
            ->where('id_pengguna', $this->idPengguna())
            ->orderByDesc('persentase_kecocokan')
            ->take(10)
            ->get()
            ->map(fn ($item) => $this->sembunyikanInfoLengkap($item));

        return view('barang-temuan.hasil-kecocokan', ['hasil' => $hasil]);
    }

    // Skor 0-100: jenis barang 40, ciri & deskripsi 30, lokasi 20, tanggal 10.
    private function cocokkanDeskripsi(array $kriteria, LaporanTemuan $temuan): float
    {
        $laporan = $temuan->laporan;
        $teksBarang = $laporan->nama_barang . ' ' . $laporan->deskripsi . ' ' . $laporan->kategori?->nama_kategori;

        $skor = 40 * $this->porsiKataCocok($kriteria['jenis'], $teksBarang)
            + 30 * $this->porsiKataCocok($kriteria['ciri'] . ' ' . ($kriteria['deskripsi'] ?? ''), $teksBarang)
            + 20 * $this->porsiKataCocok($kriteria['lokasi'], $temuan->lokasi_temuan);

        // Barang ditemukan pada hari hilang atau sesudahnya, makin dekat makin tinggi.
        $selisihHari = Carbon::parse($kriteria['tanggal'])->startOfDay()->diffInDays($temuan->tanggal_temu, false);
        if ($selisihHari >= 0 && $selisihHari <= 3) {
            $skor += 10;
        } elseif ($selisihHari > 3 && $selisihHari <= 7) {
            $skor += 5;
        }

        return round($skor, 2);
    }

    // Berapa bagian kata dari $kalimat yang muncul di $teks (0 sampai 1).
    private function porsiKataCocok(string $kalimat, ?string $teks): float
    {
        $kata = $this->pecahKata($kalimat);
        if (! $kata) {
            return 0;
        }

        $teks = Str::lower($teks ?? '');
        $cocok = array_filter($kata, fn ($k) => Str::contains($teks, $k));

        return count($cocok) / count($kata);
    }

    private function pecahKata(string $kalimat): array
    {
        $kata = preg_split('/[^a-z0-9]+/', Str::lower($kalimat), -1, PREG_SPLIT_NO_EMPTY);

        return array_values(array_filter(
            array_unique($kata),
            fn ($k) => strlen($k) >= 3 && ! in_array($k, self::KATA_UMUM)
        ));
    }

    // Hanya info umum yang ditampilkan (deskripsi barang tidak ikut).
    private function sembunyikanInfoLengkap(HasilKecocokan $item): array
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
