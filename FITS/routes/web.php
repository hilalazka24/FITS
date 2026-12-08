<?php

use App\Http\Controllers\AiController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\KlaimController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LaporanKehilanganController;
use App\Http\Controllers\LaporanTemuanController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\NotifikasiController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\TemuanController;
use App\Http\Middleware\PastikanLogin;
use Illuminate\Support\Facades\Route;

// === Login MyITS SSO (LoginController) — boleh dibuka tanpa login ===
Route::redirect('/', '/beranda')->name('home');
Route::get('/login', [LoginController::class, 'redirectSSO'])->name('login');
Route::post('/login', [LoginController::class, 'masukSimulasi'])->name('login.simulasi');
Route::get('/login/callback', [LoginController::class, 'callbackSSO'])->name('login.callback');

// Semua halaman di bawah ini wajib login.
Route::middleware(PastikanLogin::class)->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // === Beranda (BerandaController) ===
    Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');

    // === Lapor Kehilangan (LaporanKehilanganController) ===
    Route::get('/lapor-kehilangan', [LaporanKehilanganController::class, 'create'])->name('lapor-kehilangan');
    Route::post('/lapor-kehilangan', [LaporanKehilanganController::class, 'simpanLangkah1'])->name('lapor-kehilangan.langkah1');
    Route::get('/lapor-kehilangan/detail', [LaporanKehilanganController::class, 'detail'])->name('kirim-laporan-kehilangan');
    Route::post('/lapor-kehilangan/detail', [LaporanKehilanganController::class, 'store'])->name('lapor-kehilangan.store');
    Route::get('/lapor-kehilangan/berhasil/{idLaporan}', [LaporanKehilanganController::class, 'berhasil'])->name('laporan-kehilangan-berhasil');

    // === Lapor Temuan (LaporanTemuanController) ===
    Route::get('/lapor-temuan', [LaporanTemuanController::class, 'create'])->name('lapor-temuan');
    Route::get('/lapor-temuan/foto', [LaporanTemuanController::class, 'create'])->name('unggah-foto-laporan-temuan');
    Route::post('/lapor-temuan/foto', [LaporanTemuanController::class, 'unggahFoto'])->name('lapor-temuan.foto');
    Route::get('/lapor-temuan/detail', [LaporanTemuanController::class, 'detail'])->name('detail-laporan-temuan');
    Route::post('/lapor-temuan/detail', [LaporanTemuanController::class, 'simpanDetail'])->name('lapor-temuan.detail');
    Route::get('/lapor-temuan/kirim', [LaporanTemuanController::class, 'ringkasan'])->name('kirim-laporan');
    Route::post('/lapor-temuan/kirim', [LaporanTemuanController::class, 'store'])->name('lapor-temuan.store');
    Route::get('/lapor-temuan/terkirim/{idLaporan}', [LaporanTemuanController::class, 'terkirim'])->name('laporan-terkirim');
    Route::get('/pos-penyerahan/{idLokasi?}', [LaporanTemuanController::class, 'posPenyerahan'])->name('peta-pos-penyerahan-barang');

    // === Barang Temuan: daftar, filter, detail (TemuanController) ===
    Route::get('/barang-temuan', [TemuanController::class, 'index'])->name('barang-temuan');
    Route::get('/barang-temuan/filter', [TemuanController::class, 'formFilter'])->name('filter-barang-temuan');
    Route::get('/barang-temuan/hasil-filter', [TemuanController::class, 'filter'])->name('hasil-filter-barang-temuan');
    Route::get('/barang-temuan/detail/{idLaporan?}', [TemuanController::class, 'show'])->name('ajukan-verifikasi-klaim');

    // === Barang Temuan: AI Assist (AiController) ===
    Route::view('/barang-temuan/ai', 'barang-temuan.ai-filter')->name('ai-filter');
    Route::post('/barang-temuan/ai', [AiController::class, 'scan'])->name('ai.scan');
    Route::get('/barang-temuan/hasil-kecocokan', [AiController::class, 'hasil'])->name('hasil-kecocokan');

    // === Klaim (KlaimController) ===
    Route::post('/klaim', [KlaimController::class, 'ajukan'])->name('klaim.ajukan');
    Route::get('/klaim/{idKlaim}/verifikasi', [KlaimController::class, 'verifikasi'])->name('verifikasi-klaim');
    Route::post('/klaim/{idKlaim}/verifikasi', [KlaimController::class, 'periksaJawaban'])->name('klaim.jawaban');
    Route::get('/klaim/{idKlaim}/bukti', [KlaimController::class, 'bukti'])->name('unggah-bukti-verifikasi-klaim');
    Route::post('/klaim/{idKlaim}/bukti', [KlaimController::class, 'prosesKlaim'])->name('klaim.proses');
    Route::get('/klaim/{idKlaim}/berhasil', [KlaimController::class, 'berhasil'])->name('klaim-berhasil');

    // === Laporan Saya (LaporanController) ===
    Route::get('/laporan', [LaporanController::class, 'index'])->defaults('status', 'semua')->name('daftar-laporan');
    Route::get('/laporan/aktif', [LaporanController::class, 'index'])->defaults('status', 'aktif')->name('daftar-laporan-aktif');
    Route::get('/laporan/selesai', [LaporanController::class, 'index'])->defaults('status', 'selesai')->name('daftar-laporan-selesai');
    Route::get('/laporan/detail/{idLaporan?}', [LaporanController::class, 'show'])->name('detail-laporan');
    Route::get('/laporan/perpanjang/{idLaporan}', [LaporanController::class, 'formPerpanjang'])->name('perpanjang-laporan');
    Route::post('/laporan/perpanjang/{idLaporan}', [LaporanController::class, 'perpanjang'])->name('laporan.perpanjang');
    Route::get('/laporan/perpanjang/{idLaporan}/berhasil', [LaporanController::class, 'perpanjangBerhasil'])->name('perpanjang-laporan-berhasil');

    // === Notifikasi (NotifikasiController) ===
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi');
    Route::get('/notifikasi/{idNotifikasi}', [NotifikasiController::class, 'show'])->name('notifikasi.show');

    // === Profil (ProfilController) ===
    Route::get('/profil', [ProfilController::class, 'index'])->name('profil-akun');
    Route::get('/profil/bantuan', [ProfilController::class, 'bantuan'])->name('pusat-bantuan');
    Route::get('/profil/keluar', [ProfilController::class, 'keluar'])->name('keluar-akun');
    Route::view('/profil/pengaturan', 'profil.pengaturan-akun')->name('pengaturan-akun');
});
