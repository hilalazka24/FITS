<?php

use App\Http\Controllers\KlaimController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\LaporanKehilanganController;
use App\Http\Controllers\LaporanTemuanController;
use App\Http\Controllers\TemuanController;
use Illuminate\Support\Facades\Route;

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
Route::view('/pos-penyerahan', 'temuan.peta-pos-penyerahan-barang')->name('peta-pos-penyerahan-barang');

// === Barang Temuan (TemuanController) ===
Route::get('/barang-temuan', [TemuanController::class, 'index'])->name('barang-temuan');
Route::get('/barang-temuan/detail/{idLaporan?}', [TemuanController::class, 'show'])->name('ajukan-verifikasi-klaim');
Route::view('/barang-temuan/filter', 'barang-temuan.filter-barang-temuan')->name('filter-barang-temuan');
Route::view('/barang-temuan/hasil-filter', 'barang-temuan.hasil-filter-barang-temuan')->name('hasil-filter-barang-temuan');
Route::view('/barang-temuan/ai', 'barang-temuan.ai-filter')->name('ai-filter');
Route::view('/barang-temuan/hasil-kecocokan', 'barang-temuan.hasil-kecocokan')->name('hasil-kecocokan');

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
Route::view('/laporan/perpanjang', 'laporan.perpanjang-laporan')->name('perpanjang-laporan');
Route::view('/laporan/perpanjang/berhasil', 'laporan.perpanjang-laporan-berhasil')->name('perpanjang-laporan-berhasil');

// === Notifikasi ===
Route::view('/notifikasi', 'notifikasi.notifikasi')->name('notifikasi');

// === Profil ===
Route::view('/profil', 'profil.profil-akun')->name('profil-akun');
Route::view('/profil/pengaturan', 'profil.pengaturan-akun')->name('pengaturan-akun');
Route::view('/profil/keluar', 'profil.keluar-akun')->name('keluar-akun');
