<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\Notifikasi;
use App\Models\PusatBantuan;

// Use case: Melihat Profil Akun (+ Pusat Bantuan dan dialog Keluar)
class ProfilController extends Controller
{
    // Halaman profil: nama, NRP, departemen.
    public function index()
    {
        return view('profil.profil-akun', $this->dataProfil());
    }

    // Halaman Pusat Bantuan: daftar FAQ dan kontak pengelola.
    public function bantuan()
    {
        $faq = PusatBantuan::orderBy('id_bantuan')->get();

        return view('profil.pusat-bantuan', [
            'faq' => $faq,
            'kontak' => $faq->pluck('kontak_pengelola')->filter()->first() ?? '-',
        ]);
    }

    // Dialog "Keluar dari Akun?" (tombol Keluar diproses oleh LoginController::keluar()).
    public function keluar()
    {
        return view('profil.keluar-akun', $this->dataProfil());
    }

    // Data yang dipakai halaman profil dan dialog keluar.
    private function dataProfil(): array
    {
        $akun = AkunPengguna::findOrFail($this->idPengguna());

        $foto = $akun->foto_profil && file_exists(public_path('storage/' . $akun->foto_profil))
            ? 'storage/' . $akun->foto_profil
            : 'images/avatar.jpg';

        return [
            'pengguna' => [
                'nama' => $akun->nama,
                'nrp' => $akun->nrp,
                'departemen' => $akun->departemen ?? '-',
                'foto' => $foto,
            ],
            'jumlahNotif' => Notifikasi::where('id_pengguna', $akun->id_pengguna)->where('sudah_dibaca', false)->count(),
        ];
    }
}
