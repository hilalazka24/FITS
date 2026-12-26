<?php

namespace App\Http\Controllers;

use App\Models\Laporan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * laporan_controller (CDR Gambar 2.2)
 * Use case: Melihat Laporan Barang-barang Kehilangan / status laporan (FR-20, FR-21)
 * PIC: Miftahul Arifin Sofyan
 *
 * Sesuai CDR, fitur perpanjangan laporan dihapus: laporan tetap aktif sampai barangnya ditemukan.
 */
class LaporanController extends Controller
{
    /**
     * Halaman untuk setiap tab status.
     */
    private const HALAMAN = [
        'semua' => 'laporan.daftar-laporan',
        'aktif' => 'laporan.daftar-laporan-aktif',
        'selesai' => 'laporan.daftar-laporan-selesai',
    ];

    /**
     * CDR: index(id_pengguna: int, status: string): view
     * Daftar laporan milik pengguna. $status = 'semua' | 'aktif' | 'selesai' (dari routes/web.php).
     */
    public function index(string $status): View
    {
        $daftarLaporan = Laporan::with(['temuan', 'kehilangan', 'foto'])
            ->where('id_pengguna', $this->idPengguna())
            ->orderByDesc('tanggal_dibuat')
            ->get();

        $laporan = $this->filter_status($daftarLaporan, $status)->map(fn (Laporan $item) => [
            'id' => $item->id_laporan,
            'nama' => $item->nama_barang,
            'tanggal' => $this->tanggal($item->tanggal_dibuat, 'j M'),
            'lokasi' => $item->lokasiBarang(),
            'status' => $item->labelStatus(),
            'foto' => $item->urlFoto(),
        ]);

        return view(self::HALAMAN[$status] ?? self::HALAMAN['semua'], ['laporan' => $laporan]);
    }

    /**
     * CDR: filter_status(daftar_laporan: array, status: string): array
     * Saring daftar laporan sesuai tab yang dipilih.
     *
     * @param  Collection<int, Laporan>  $daftarLaporan
     * @return Collection<int, Laporan>
     */
    public function filter_status(Collection $daftarLaporan, string $status): Collection
    {
        return match ($status) {
            'aktif' => $daftarLaporan->where('status', 'Aktif')->values(),
            'selesai' => $daftarLaporan->where('status', 'Selesai')->values(),
            default => $daftarLaporan,
        };
    }

    /**
     * CDR: show(id_laporan: int, id_pengguna: int): view
     * Detail satu laporan beserta riwayat statusnya.
     */
    public function show(int $idLaporan): View
    {
        $laporan = Laporan::with(['temuan', 'kehilangan', 'foto'])
            ->where('id_pengguna', $this->idPengguna())
            ->findOrFail($idLaporan);

        $riwayat = $this->ambil_riwayat_status($laporan->id_laporan);

        // Langkah berikutnya yang sedang ditunggu.
        if ($laporan->status === 'Aktif') {
            $riwayat[] = [
                'judul' => $this->langkah_berikutnya($laporan),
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
        ]);
    }

    /**
     * CDR: ambil_riwayat_status(id_laporan: int): array
     * Riwayat status kronologis dari tabel riwayat_laporan (FR-21).
     *
     * @return list<array{judul: string, waktu: string, ket: ?string, status: string, ikon: string}>
     */
    public function ambil_riwayat_status(int $idLaporan): array
    {
        return Laporan::findOrFail($idLaporan)->riwayat->map(fn ($riwayat) => [
            'judul' => $riwayat->status,
            'waktu' => $this->tanggal($riwayat->waktu, 'j M • H.i'),
            'ket' => $riwayat->keterangan,
            'status' => 'done',
            'ikon' => 'check',
        ])->values()->all();
    }

    /**
     * CDR: buka_form_lapor_kehilangan(): view
     * Tombol "+" di halaman Daftar Laporan membuka Halaman Lapor Kehilangan.
     */
    public function buka_form_lapor_kehilangan(): RedirectResponse
    {
        return redirect()->route('lapor-kehilangan');
    }

    private function langkah_berikutnya(Laporan $laporan): string
    {
        if ($laporan->jenis === 'kehilangan') {
            return 'Mencari barang temuan yang cocok';
        }

        return $laporan->temuan?->status_klaim === 'Sudah Diklaim'
            ? 'Menunggu diambil pemilik di pos'
            : 'Menunggu pemilik mengklaim';
    }
}
