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
     * Route: GET /laporan, /laporan/aktif, /laporan/selesai
     *
     * Fungsi: Menampilkan daftar Laporan Saya milik pengguna yang sedang login, dari yang terbaru,
     *         sesuai tab yang dipilih (semua, aktif, atau selesai). Tiap laporan ditampilkan
     *         dengan nama barang, tanggal, lokasi, status, dan foto.
     *
     * Created by Miftahul 5026241162
     */
    public function index(string $status): View
    {
        $daftarLaporan = Laporan::with(['temuan', 'kehilangan', 'foto'])
            ->where('id_pengguna', $this->id_pengguna())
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
     *
     * Fungsi: Menyaring daftar laporan menurut tab: 'aktif' hanya laporan berstatus Aktif,
     *         'selesai' hanya yang Selesai, selain itu semua laporan ditampilkan.
     *
     * Created by Miftahul 5026241162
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
     * Route: GET /laporan/detail/{idLaporan}
     *
     * Fungsi: Menampilkan detail satu laporan beserta riwayat statusnya. Hanya laporan milik
     *         pengguna yang login yang bisa dibuka. Untuk laporan aktif, ditambahkan langkah
     *         berikutnya yang sedang ditunggu.
     *
     * Created by Miftahul 5026241162
     */
    public function show(int $idLaporan): View
    {
        $laporan = Laporan::with(['temuan', 'kehilangan', 'foto'])
            ->where('id_pengguna', $this->id_pengguna())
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
     *
     * Fungsi: Mengambil riwayat status laporan secara kronologis dari tabel riwayat_laporan, lalu
     *         mengubahnya ke format yang dipakai halaman detail (FR-21).
     *
     * Created by Miftahul 5026241162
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
     * Route: GET /laporan/buat
     *
     * Fungsi: Tombol "+" di halaman Daftar Laporan: mengarahkan pengguna ke halaman Lapor
     *         Kehilangan.
     *
     * Created by Miftahul 5026241162
     */
    public function buka_form_lapor_kehilangan(): RedirectResponse
    {
        return redirect()->route('lapor-kehilangan');
    }

    /**
     * Fungsi: Menentukan teks langkah berikutnya pada riwayat laporan aktif. Laporan kehilangan
     *         menunggu barang temuan yang cocok. Laporan temuan menunggu pemilik mengklaim, atau
     *         menunggu diambil di pos bila sudah diklaim.
     *
     * Created by Miftahul 5026241162
     */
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
