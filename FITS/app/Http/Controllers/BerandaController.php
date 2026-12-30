<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\Laporan;
use App\Models\LaporanTemuan;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * beranda_controller (CDR Gambar 2.2)
 * Use case: Melihat Ringkasan Aktivitas / Masuk beranda (FR-02)
 * PIC: Adelia Maritza Rani
 */
class BerandaController extends Controller
{
    /**
     * Warna badge untuk setiap status laporan.
     */
    private const BADGE = [
        'Diverifikasi' => 'badge-yellow-soft',
        'Ditemukan' => 'badge-green',
        'Selesai' => 'badge-gray',
    ];

    /**
     * CDR: index(id_pengguna: int): view
     */
    public function index(): View
    {
        return view('beranda.halaman-beranda', $this->ambil_ringkasan_aktivitas($this->id_pengguna()));
    }

    /**
     * CDR: ambil_ringkasan_aktivitas(id_pengguna: int): array
     * Nama pengguna, 2 laporan terbaru, dan statistik dari database.
     *
     * @return array{nama: string, aktivitas: Collection<int, array<string, mixed>>, barangKembali: int, sedangDicari: int}
     */
    public function ambil_ringkasan_aktivitas(int $idPengguna): array
    {
        $pengguna = AkunPengguna::findOrFail($idPengguna);

        $aktivitas = Laporan::with(['temuan.lokasiPenyerahan', 'kehilangan', 'foto'])
            ->where('id_pengguna', $pengguna->id_pengguna)
            ->orderByDesc('tanggal_dibuat')
            ->take(2)
            ->get()
            ->map(fn (Laporan $laporan) => [
                'id' => $laporan->id_laporan,
                'nama' => $laporan->nama_barang,
                'tanggal' => $this->tanggal($laporan->tanggal_dibuat, 'j M'),
                'lokasi' => $laporan->lokasiBarang(),
                'pos' => $laporan->temuan?->lokasiPenyerahan?->nama_pos,
                'status' => $laporan->labelStatus(),
                'badge' => self::BADGE[$laporan->labelStatus()],
                'foto' => $laporan->urlFoto(),
            ]);

        return [
            'nama' => strtok($pengguna->nama, ' '), // nama depan saja
            'aktivitas' => $aktivitas,
            'barangKembali' => LaporanTemuan::where('status_klaim', 'Sudah Diklaim')->count(),
            'sedangDicari' => Laporan::where('jenis', 'kehilangan')->where('status', 'Aktif')->count(),
        ];
    }
}
