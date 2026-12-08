<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use Illuminate\Support\Str;

// Use case: Melihat Notifikasi
class NotifikasiController extends Controller
{
    // Daftar notifikasi: yang belum dibaca di "Terbaru", yang sudah dibaca di "Sebelumnya".
    public function index()
    {
        $semua = Notifikasi::where('id_pengguna', $this->idPengguna())
            ->orderByDesc('waktu')
            ->get();

        $grup = [
            'Terbaru' => $semua->where('sudah_dibaca', false)->map(fn ($n) => $this->tampilan($n))->values(),
            'Sebelumnya' => $semua->where('sudah_dibaca', true)->map(fn ($n) => $this->tampilan($n))->values(),
        ];

        return view('notifikasi.notifikasi', ['grup' => array_filter($grup, fn ($daftar) => $daftar->isNotEmpty())]);
    }

    // Klik notifikasi: tandai sudah dibaca lalu tampilkan daftar laporan terbaru.
    public function show($idNotifikasi)
    {
        $notifikasi = Notifikasi::where('id_pengguna', $this->idPengguna())->findOrFail($idNotifikasi);
        $notifikasi->update(['sudah_dibaca' => true]);

        return redirect()->route('daftar-laporan');
    }

    // Ubah satu baris notifikasi menjadi data untuk kartu di halaman.
    private function tampilan(Notifikasi $notifikasi): array
    {
        [$jenis, $ikon] = $this->jenisNotifikasi($notifikasi->judul);

        return [
            'jenis' => $jenis,
            'ikon' => $ikon,
            'judul' => $notifikasi->judul,
            'pesan' => $notifikasi->pesan,
            'waktu' => $notifikasi->waktu->locale('id')->diffForHumans(),
            'aksi' => [['Lihat detail', route('notifikasi.show', $notifikasi->id_notifikasi), 'button-outline']],
        ];
    }

    // Warna dan ikon kartu ditentukan dari kata di judul notifikasi.
    private function jenisNotifikasi(string $judul): array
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
