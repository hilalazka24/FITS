<?php

namespace App\Http\Controllers;

use App\Models\PusatBantuan;
use Illuminate\View\View;

/**
 * bantuan_controller (CDR Gambar 2.2)
 * Use case: Menghubungi bantuan (FR-24), dibuka dari halaman Profil
 * PIC: Ahmad 'Aaqila Akbar
 */
class BantuanController extends Controller
{
    /**
     * CDR: index(): view
     * Halaman Pusat Bantuan: daftar FAQ dan kontak pengelola dari tabel pusat_bantuan.
     */
    public function index(): View
    {
        $faq = PusatBantuan::orderBy('id_bantuan')->get();

        return view('profil.pusat-bantuan', [
            'faq' => $faq,
            'kontak' => $faq->pluck('kontak_pengelola')->filter()->first() ?? '-',
        ]);
    }
}
