<?php

namespace App\Http\Controllers;

use App\Models\AkunPengguna;
use App\Models\Notifikasi;
use Illuminate\View\View;

/**
 * profil_controller (CDR Gambar 2.2)
 * Use case: Melihat profile (FR-22) + dialog Keluar dari akun (FR-23)
 * PIC: Ahmad 'Aaqila Akbar (PIC "Melihat Profil Akun" di CDR masih "-")
 */
class ProfilController extends Controller
{
    /**
     * CDR: show(id_pengguna: int): view
     * Halaman profil: nama, NRP, departemen dari tabel akun_pengguna.
     */
    public function show(): View
    {
        return view('profil.profil-akun', $this->data_profil());
    }

    /**
     * Tambahan (di luar CDR): dialog "Keluar dari Akun?".
     * Tombol Keluar di dialog diproses oleh LoginController::keluar().
     */
    public function konfirmasi_keluar(): View
    {
        return view('profil.keluar-akun', $this->data_profil());
    }

    /**
     * Data yang dipakai halaman profil dan dialog keluar.
     *
     * @return array{pengguna: array{nama: string, nrp: string, departemen: string, foto: string}, jumlahNotif: int}
     */
    private function data_profil(): array
    {
        $akun = AkunPengguna::findOrFail($this->id_pengguna());

        $foto = $akun->foto_profil && file_exists(public_path('storage/'.$akun->foto_profil))
            ? 'storage/'.$akun->foto_profil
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
