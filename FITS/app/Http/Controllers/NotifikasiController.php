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
     *
     * Fungsi: Menampilkan notifikasi pengguna dari yang paling baru. Notifikasi yang belum
     *         dibaca masuk ke bagian "Terbaru" dan yang sudah dibaca ke bagian "Sebelumnya".
     *
     * Created by Alwida 5026241090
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
     *
     * Fungsi: Memastikan notifikasi yang dipilih milik pengguna yang sedang login, menandainya
     *         sebagai sudah dibaca, lalu membuka halaman Daftar Laporan sesuai storyboard 10.
     *
     * Created by Alwida 5026241090
     */
    public function show(int $idNotifikasi): RedirectResponse
    {
        $notifikasi = Notifikasi::where('id_pengguna', $this->id_pengguna())->findOrFail($idNotifikasi);

        $this->tandai_dibaca($notifikasi->id_notifikasi);

        return redirect()->route('daftar-laporan');
    }

    /**
     * CDR: tandai_dibaca(id_notifikasi: int): void
     *
     * Fungsi: Mengubah nilai kolom sudah_dibaca menjadi true untuk notifikasi dengan ID yang diberikan.
     *
     * Created by Alwida 5026241090
     */
    public function tandai_dibaca(int $idNotifikasi): void
    {
        Notifikasi::whereKey($idNotifikasi)->update(['sudah_dibaca' => true]);
    }

    /**
     * Fungsi: Menyiapkan jenis, ikon, judul, pesan, waktu, dan tombol "Lihat detail"
     *         untuk setiap kartu notifikasi.
     *
     * Created by Alwida 5026241090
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
     * Fungsi: Menentukan jenis dan ikon kartu berdasarkan kata kunci dalam judul notifikasi.
     *
     * Created by Alwida 5026241090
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
