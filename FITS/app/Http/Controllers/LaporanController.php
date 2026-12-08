<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use App\Models\Notifikasi;
use Illuminate\Http\Request;

// Use case: Melihat Laporan Barang-barang (Laporan Saya) + memperpanjang laporan
class LaporanController extends Controller
{
    // Pilihan lama perpanjangan (hari).
    private const DURASI = [7, 14, 30];

    // Daftar laporan milik pengguna. $status = 'semua' | 'aktif' | 'selesai' (dari routes/web.php).
    public function index($status)
    {
        $this->tutupLaporanKedaluwarsa();

        $query = Laporan::with(['temuan', 'kehilangan', 'foto'])
            ->where('id_pengguna', $this->idPengguna())
            ->orderByDesc('tanggal_dibuat');

        if ($status === 'aktif') {
            $query->where('status', 'Aktif');
        } elseif ($status === 'selesai') {
            $query->where('status', 'Selesai');
        }

        $laporan = $query->get()->map(fn ($item) => [
            'id' => $item->id_laporan,
            'nama' => $item->nama_barang,
            'tanggal' => $this->tanggal($item->tanggal_dibuat, 'j M'),
            'lokasi' => $item->lokasiBarang(),
            'status' => $item->labelStatus(),
            'foto' => $item->urlFoto(),
        ]);

        $halaman = [
            'semua' => 'laporan.daftar-laporan',
            'aktif' => 'laporan.daftar-laporan-aktif',
            'selesai' => 'laporan.daftar-laporan-selesai',
        ];

        return view($halaman[$status], ['laporan' => $laporan]);
    }

    // Detail satu laporan beserta riwayat statusnya.
    public function show($idLaporan = null)
    {
        if (! $idLaporan) {
            return redirect()->route('daftar-laporan');
        }

        $laporan = $this->laporanSaya($idLaporan);

        // Riwayat yang sudah terjadi (tabel riwayat_laporan).
        $riwayat = $laporan->riwayat->map(fn ($r) => [
            'judul' => $r->status,
            'waktu' => $this->tanggal($r->waktu, 'j M • H.i'),
            'ket' => $r->keterangan,
            'status' => 'done',
            'ikon' => 'check',
        ])->all();

        // Langkah berikutnya yang sedang ditunggu.
        if ($laporan->status === 'Aktif') {
            $riwayat[] = [
                'judul' => $this->langkahBerikutnya($laporan),
                'waktu' => 'Menunggu...',
                'ket' => null,
                'status' => 'current',
                'ikon' => 'hourglass',
            ];
        }

        return view('laporan.detail-laporan', [
            'item' => [
                'id' => $laporan->id_laporan,
                'nama' => $laporan->nama_barang,
                'foto' => $laporan->urlFoto(),
                'status' => $laporan->labelStatus(),
                'tanggal' => $this->tanggal($laporan->tanggal_dibuat),
                'lokasi' => $laporan->lokasiBarang(),
            ],
            'riwayat' => $riwayat,
            'sisaHari' => $laporan->status === 'Aktif' ? $this->sisaHari($laporan) : null,
        ]);
    }

    // Halaman pilih durasi perpanjangan.
    public function formPerpanjang($idLaporan)
    {
        $laporan = $this->laporanSaya($idLaporan);

        if ($laporan->status !== 'Aktif') {
            return redirect()->route('detail-laporan', $laporan->id_laporan);
        }

        $batas = $laporan->batasAktif();

        $durasi = array_map(fn ($hari) => [
            'hari' => $hari,
            'sampai' => $this->tanggal($batas->copy()->addDays($hari)),
            'ikon' => ['7' => 'clock', '14' => 'badge-check', '30' => 'calendar-repeat'][$hari],
            'saran' => $hari === 14,
        ], self::DURASI);

        return view('laporan.perpanjang-laporan', [
            'item' => [
                'id' => $laporan->id_laporan,
                'nama' => $laporan->nama_barang,
                'nomor' => $laporan->nomor_laporan,
                'foto' => $laporan->urlFoto(),
                'berakhir' => $this->tanggal($batas),
            ],
            'durasi' => $durasi,
        ]);
    }

    // Simpan perpanjangan sebagai riwayat laporan.
    public function perpanjang(Request $request, $idLaporan)
    {
        $laporan = $this->laporanSaya($idLaporan);

        if ($laporan->status !== 'Aktif') {
            return redirect()->route('detail-laporan', $laporan->id_laporan);
        }

        $request->validate([
            'durasi' => 'required|in:'.implode(',', self::DURASI),
            'keterangan' => 'nullable|max:200',
        ], $this->pesanValidasi());

        $laporan->riwayat()->create([
            'status' => 'Diperpanjang',
            'waktu' => now(),
            // Angka di depan dibaca oleh Laporan::batasAktif()
            'keterangan' => $request->durasi.' hari'.($request->keterangan ? ' - '.$request->keterangan : ''),
        ]);

        Notifikasi::kirim(
            $this->idPengguna(),
            'Laporan diperpanjang',
            'Laporan "'.$laporan->nama_barang.'" diperpanjang '.$request->durasi.' hari.'
        );

        return redirect()->route('perpanjang-laporan-berhasil', $laporan->id_laporan);
    }

    // Halaman perpanjangan berhasil.
    public function perpanjangBerhasil($idLaporan)
    {
        $laporan = $this->laporanSaya($idLaporan);

        return view('laporan.perpanjang-laporan-berhasil', [
            'item' => [
                'id' => $laporan->id_laporan,
                'nomor' => $laporan->nomor_laporan,
                'aktifSampai' => $this->tanggal($laporan->batasAktif()),
                'sisaHari' => $this->sisaHari($laporan),
            ],
        ]);
    }

    // Laporan milik pengguna yang sedang login (pengguna lain tidak bisa membukanya).
    private function laporanSaya($idLaporan): Laporan
    {
        return Laporan::with(['temuan', 'kehilangan', 'foto', 'riwayat'])
            ->where('id_pengguna', $this->idPengguna())
            ->findOrFail($idLaporan);
    }

    // Laporan aktif yang sudah melewati batas waktunya ditutup otomatis.
    private function tutupLaporanKedaluwarsa(): void
    {
        $laporanAktif = Laporan::with('riwayat')
            ->where('id_pengguna', $this->idPengguna())
            ->where('status', 'Aktif')
            ->get();

        foreach ($laporanAktif as $laporan) {
            if ($laporan->batasAktif()->isPast()) {
                $laporan->update(['status' => 'Selesai']);
                $laporan->riwayat()->create([
                    'status' => 'Ditutup Otomatis',
                    'waktu' => now(),
                    'keterangan' => 'Masa aktif laporan sudah habis',
                ]);
                Notifikasi::kirim($this->idPengguna(), 'Laporan ditutup', 'Laporan "'.$laporan->nama_barang.'" ditutup karena masa aktifnya habis.');
            }
        }
    }

    private function sisaHari(Laporan $laporan): int
    {
        return (int) max(0, now()->startOfDay()->diffInDays($laporan->batasAktif()->startOfDay(), false));
    }

    private function langkahBerikutnya(Laporan $laporan): string
    {
        if ($laporan->jenis === 'kehilangan') {
            return 'Mencari barang temuan yang cocok';
        }

        return $laporan->temuan?->status_klaim === 'Sudah Diklaim'
            ? 'Menunggu diambil pemilik di pos'
            : 'Menunggu pemilik mengklaim';
    }
}
