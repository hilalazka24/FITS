<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\Laporan;
use App\Models\LaporanTemuan;

// Use case: Melihat Ringkasan Aktivitas (Beranda)
class BerandaController extends Controller
{
    // Warna badge untuk setiap status laporan.
    private const BADGE = [
        'Diverifikasi' => 'badge-yellow-soft',
        'Ditemukan' => 'badge-green',
        'Selesai' => 'badge-gray',
    ];

    public function index()
    {
        $pengguna = AkunPengguna::findOrFail($this->idPengguna());

        // 2 laporan terbaru milik pengguna.
        $aktivitas = Laporan::with(['temuan.lokasiPenyerahan', 'kehilangan', 'foto'])
            ->where('id_pengguna', $pengguna->id_pengguna)
            ->orderByDesc('tanggal_dibuat')
            ->take(2)
            ->get()
            ->map(fn ($laporan) => [
                'id' => $laporan->id_laporan,
                'nama' => $laporan->nama_barang,
                'tanggal' => $this->tanggal($laporan->tanggal_dibuat, 'j M'),
                'lokasi' => $laporan->lokasiBarang(),
                'pos' => $laporan->temuan?->lokasiPenyerahan?->nama_pos,
                'status' => $laporan->labelStatus(),
                'badge' => self::BADGE[$laporan->labelStatus()],
                'foto' => $laporan->urlFoto(),
            ]);

        return view('beranda.halaman-beranda', [
            'nama' => strtok($pengguna->nama, ' '), // nama depan saja
            'aktivitas' => $aktivitas,
            'barangKembali' => LaporanTemuan::where('status_klaim', 'Sudah Diklaim')->count(),
            'sedangDicari' => Laporan::where('jenis', 'kehilangan')->where('status', 'Aktif')->count(),
        ]);
    }
}
