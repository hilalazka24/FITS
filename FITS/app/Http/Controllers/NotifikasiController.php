<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * notifikasi_controller (CDR Gambar 2.2)
 * Use case: Melihat notifikasi (FR-25)
 * PIC: Alwida Rahmat
 */
class NotifikasiController extends Controller
{
    /**
     * CDR: index(id_pengguna: int): view
     * Daftar notifikasi: yang belum dibaca di "Terbaru", yang sudah dibaca di "Sebelumnya".
     */
    public function index(): View
    {
        $semua = Notifikasi::where('id_pengguna', $this->id_pengguna())
            ->orderByDesc('waktu')
            ->get();

        $grup = [
            'Terbaru' => $semua->where('sudah_dibaca', false)->map(fn (Notifikasi $n) => $this->tampilan($n))->values(),
            'Sebelumnya' => $semua->where('sudah_dibaca', true)->map(fn (Notifikasi $n) => $this->tampilan($n))->values(),
        ];

        return view('notifikasi.notifikasi', ['grup' => array_filter($grup, fn ($daftar) => $daftar->isNotEmpty())]);
    }

    /**
     * CDR: show(id_notifikasi: int, id_pengguna: int): view
     * Klik notifikasi: tandai sudah dibaca lalu buka Daftar Laporan (alur storyboard 10).
     */
    public function show(int $idNotifikasi): RedirectResponse
    {
        $notifikasi = Notifikasi::where('id_pengguna', $this->id_pengguna())->findOrFail($idNotifikasi);

        $this->tandai_dibaca($notifikasi->id_notifikasi);

        return redirect()->route('daftar-laporan');
    }

    /**
     * CDR: tandai_dibaca(id_notifikasi: int): void
     * Ubah kolom sudah_dibaca menjadi true di tabel notifikasi.
     */
    public function tandai_dibaca(int $idNotifikasi): void
    {
        Notifikasi::whereKey($idNotifikasi)->update(['sudah_dibaca' => true]);
    }

    /**
     * Ubah satu baris notifikasi menjadi data untuk kartu di halaman.
     *
     * @return array<string, mixed>
     */
    private function tampilan(Notifikasi $notifikasi): array
    {
        [$jenis, $ikon] = $this->jenis_notifikasi($notifikasi->judul);

        return [
            'jenis' => $jenis,
            'ikon' => $ikon,
            'judul' => $notifikasi->judul,
            'pesan' => $notifikasi->pesan,
            'waktu' => $notifikasi->waktu->locale('id')->diffForHumans(),
            'aksi' => [['Lihat detail', route('notifikasi.show', $notifikasi->id_notifikasi), 'button-outline']],
        ];
    }

    /**
     * Warna dan ikon kartu ditentukan dari kata di judul notifikasi.
     *
     * @return array{0: string, 1: string}
     */
    private function jenis_notifikasi(string $judul): array
    {
        $judul = Str::lower($judul);

        return match (true) {
            Str::contains($judul, ['ditutup', 'berakhir', 'peringatan']) => ['warning', 'alert'],
            Str::contains($judul, ['cocok']) => ['match', 'found'],
            Str::contains($judul, ['klaim', 'ditemukan']) => ['found', 'box'],
            default => ['update', 'clipboard-check'],
        };
    }
}
