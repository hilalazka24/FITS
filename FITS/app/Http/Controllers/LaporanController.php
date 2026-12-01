<?php

namespace App\Http\Controllers;

use App\Models\Laporan;

// Use case: Melihat Status Laporan (Laporan Saya)
class LaporanController extends Controller
{
    // Daftar laporan milik pengguna. $status = 'semua' | 'aktif' | 'selesai' (dari routes/web.php).
    public function index($status)
    {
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
            'lokasi' => $this->lokasi($item),
            'status' => $this->labelStatus($item),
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

        $laporan = Laporan::with(['temuan', 'kehilangan', 'foto', 'riwayat'])
            ->where('id_pengguna', $this->idPengguna())
            ->findOrFail($idLaporan);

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

        $batasAktif = $laporan->tanggal_dibuat->copy()->addDays(Laporan::MASA_AKTIF_HARI);
        $sisaHari = (int) max(0, now()->startOfDay()->diffInDays($batasAktif->copy()->startOfDay(), false));

        return view('laporan.detail-laporan', [
            'item' => [
                'nama' => $laporan->nama_barang,
                'foto' => $laporan->urlFoto(),
                'status' => $this->labelStatus($laporan),
                'tanggal' => $this->tanggal($laporan->tanggal_dibuat),
                'lokasi' => $this->lokasi($laporan),
            ],
            'riwayat' => $riwayat,
            'sisaHari' => $laporan->status === 'Aktif' ? $sisaHari : null,
        ]);
    }

    // Label status yang tampil di kartu: Diverifikasi, Ditemukan, atau Selesai.
    private function labelStatus(Laporan $laporan): string
    {
        if ($laporan->status === 'Selesai') {
            return 'Selesai';
        }

        if ($laporan->temuan?->status_klaim === 'Sudah Diklaim') {
            return 'Ditemukan';
        }

        return 'Diverifikasi';
    }

    private function lokasi(Laporan $laporan): string
    {
        return $laporan->temuan?->lokasi_temuan ?? $laporan->kehilangan?->lokasi_kehilangan ?? '-';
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
