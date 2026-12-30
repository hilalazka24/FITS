<?php

/*
|--------------------------------------------------------------------------
| Routes FITS
|--------------------------------------------------------------------------
| Setiap kelompok route diberi keterangan:
|   - PIC        : anggota yang mengerjakan (sesuai Tabel 5.1 Storyboard CDR)
|   - Use case   : nomor storyboard dan FR di CDR
|   - Controller : nama kelas controller di Gambar 2.2 CDR
|
| Nama method controller sama persis dengan CDR (Gambar 2.2).
| Method yang ditandai "tambahan" belum ada di CDR dan perlu dimasukkan saat revisi CDR.
*/

use App\Http\Controllers\AiController;
use App\Http\Controllers\BantuanController;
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

/*
| PIC: Miftahul Arifin Sofyan
| Use case: Storyboard 1 "Masuk melalui MyITS SSO" (FR-01)
| Controller: login_controller (LoginController)
| Boleh dibuka tanpa login.
*/
Route::view('/', 'halamanpembuka')->name('home'); // Halaman Pembuka: tombol "Masuk dengan MyITS" membuka /login
Route::get('/login', [LoginController::class, 'mulai_login_sso'])->name('login');
Route::post('/login', [LoginController::class, 'masuk_simulasi'])->name('login.simulasi'); // tambahan: mode simulasi selama belum ada client_id MyITS
Route::get('/login/callback', [LoginController::class, 'proses_callback'])->name('login.callback');

// Semua halaman di bawah ini wajib login.
// Parameter id di alamat hanya boleh berupa angka.
Route::pattern('idLaporan', '[0-9]+');
Route::pattern('idKlaim', '[0-9]+');
Route::pattern('idNotifikasi', '[0-9]+');
Route::pattern('idLokasi', '[0-9]+');

Route::middleware(PastikanLogin::class)->group(function () {
    /*
    | PIC: Miftahul Arifin Sofyan
    | Use case: Keluar dari akun (FR-23), dipanggil dari dialog di halaman Profil
    | Controller: login_controller (LoginController)
    */
    Route::post('/logout', [LoginController::class, 'keluar'])->name('logout');

    /*
    | PIC: Adelia Maritza Rani
    | Use case: Storyboard 4 "Melihat Ringkasan Aktivitas" (FR-02)
    | Controller: beranda_controller (BerandaController)
    */
    Route::get('/beranda', [BerandaController::class, 'index'])->name('beranda');

    /*
    | PIC: Adelia Maritza Rani
    | Use case: Storyboard 2 "Melaporkan Kehilangan" (FR-05 - FR-09)
    | Controller: laporan_kehilangan_controller (LaporanKehilanganController)
    */
    Route::get('/lapor-kehilangan', [LaporanKehilanganController::class, 'create'])->name('lapor-kehilangan');
    Route::post('/lapor-kehilangan', [LaporanKehilanganController::class, 'validasi_langkah_pertama'])->name('lapor-kehilangan.langkah1');
    Route::get('/lapor-kehilangan/detail', [LaporanKehilanganController::class, 'detail'])->name('kirim-laporan-kehilangan'); // tambahan
    Route::post('/lapor-kehilangan/detail', [LaporanKehilanganController::class, 'store'])->name('lapor-kehilangan.store');
    Route::get('/lapor-kehilangan/berhasil/{idLaporan}', [LaporanKehilanganController::class, 'berhasil'])->name('laporan-kehilangan-berhasil'); // tambahan

    /*
    | PIC: Ahmad 'Aaqila Akbar
    | Use case: Storyboard 3 "Melaporkan Temuan" (FR-03, FR-04, FR-08, FR-09)
    | Controller: laporan_temuan_controller (LaporanTemuanController)
    */
    Route::get('/lapor-temuan', [LaporanTemuanController::class, 'create'])->name('lapor-temuan');
    Route::get('/lapor-temuan/foto', [LaporanTemuanController::class, 'create'])->name('unggah-foto-laporan-temuan');
    Route::post('/lapor-temuan/foto', [LaporanTemuanController::class, 'unggah_foto'])->name('lapor-temuan.foto');
    Route::get('/lapor-temuan/detail', [LaporanTemuanController::class, 'form_detail'])->name('detail-laporan-temuan'); // tambahan (formDetail di sequence diagram)
    Route::post('/lapor-temuan/kirim', [LaporanTemuanController::class, 'ringkasan'])->name('lapor-temuan.ringkasan');
    Route::get('/lapor-temuan/kirim', [LaporanTemuanController::class, 'ringkasan'])->name('kirim-laporan');
    Route::post('/lapor-temuan', [LaporanTemuanController::class, 'store'])->name('lapor-temuan.store');
    Route::get('/lapor-temuan/terkirim/{idLaporan}', [LaporanTemuanController::class, 'terkirim'])->name('laporan-terkirim'); // tambahan
    Route::get('/pos-penyerahan/{idLokasi?}', [LaporanTemuanController::class, 'pos_penyerahan'])->name('peta-pos-penyerahan-barang'); // tambahan

    /*
    | PIC: Athallah Hilman Hilalazka
    | Use case: Storyboard 5 "Menelusuri dan Mencari Barang Temuan berdasarkan Kategori" (FR-10, FR-11)
    |           Storyboard 7 "Melihat Detail Barang Temuan" (FR-14)
    | Controller: temuan_controller (TemuanController)
    */
    Route::get('/barang-temuan', [TemuanController::class, 'index'])->name('barang-temuan');
    Route::get('/barang-temuan/filter', [TemuanController::class, 'form_filter'])->name('filter-barang-temuan');
    Route::get('/barang-temuan/hasil-filter', [TemuanController::class, 'filter'])->name('hasil-filter-barang-temuan');
    Route::get('/barang-temuan/detail/{idLaporan}', [TemuanController::class, 'show'])->name('ajukan-verifikasi-klaim');

    /*
    | PIC: Athallah Hilman Hilalazka
    | Use case: Storyboard 6 "Menelusuri dan Mencari Barang Temuan dengan AI" (FR-12, FR-13)
    | Controller: ai_controller (AiController)
    */
    Route::get('/barang-temuan/ai', [AiController::class, 'create'])->name('ai-filter');
    Route::post('/barang-temuan/ai', [AiController::class, 'cari'])->name('ai.cari');
    Route::get('/barang-temuan/hasil-kecocokan', [AiController::class, 'hasil'])->name('hasil-kecocokan'); // tambahan

    /*
    | PIC: Alwida Rahmat
    | Use case: Storyboard 8 "Mengajukan Klaim Barang" (FR-15 - FR-19)
    | Controller: klaim_controller (KlaimController)
    */
    Route::post('/klaim', [KlaimController::class, 'ajukan'])->name('klaim.ajukan');
    Route::get('/klaim/{idKlaim}/verifikasi', [KlaimController::class, 'verifikasi'])->name('verifikasi-klaim'); // tambahan
    Route::post('/klaim/{idKlaim}/verifikasi', [KlaimController::class, 'periksa_jawaban'])->name('klaim.jawaban');
    Route::get('/klaim/{idKlaim}/bukti', [KlaimController::class, 'bukti'])->name('unggah-bukti-verifikasi-klaim'); // tambahan
    Route::post('/klaim/{idKlaim}/bukti', [KlaimController::class, 'proses_klaim'])->name('klaim.proses');
    Route::get('/klaim/{idKlaim}/berhasil', [KlaimController::class, 'berhasil'])->name('klaim-berhasil'); // tambahan

    /*
    | PIC: Miftahul Arifin Sofyan
    | Use case: Storyboard 9 "Melihat Laporan Barang-barang Kehilangan" (FR-20, FR-21)
    | Controller: laporan_controller (LaporanController)
    | Catatan: fitur perpanjang laporan dihapus sesuai CDR (laporan aktif sampai barang ditemukan).
    */
    Route::get('/laporan', [LaporanController::class, 'index'])->defaults('status', 'semua')->name('daftar-laporan');
    Route::get('/laporan/aktif', [LaporanController::class, 'index'])->defaults('status', 'aktif')->name('daftar-laporan-aktif');
    Route::get('/laporan/selesai', [LaporanController::class, 'index'])->defaults('status', 'selesai')->name('daftar-laporan-selesai');
    Route::get('/laporan/detail/{idLaporan}', [LaporanController::class, 'show'])->name('detail-laporan');
    Route::get('/laporan/buat', [LaporanController::class, 'buka_form_lapor_kehilangan'])->name('buka-form-lapor-kehilangan');

    /*
    | PIC: Alwida Rahmat
    | Use case: Storyboard 10 "Melihat Notifikasi" (FR-25)
    | Controller: notifikasi_controller (NotifikasiController)
    */
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi');
    Route::get('/notifikasi/{idNotifikasi}', [NotifikasiController::class, 'show'])->name('notifikasi.show');

    /*
    | PIC: Ahmad 'Aaqila Akbar (PIC "Melihat Profil Akun" di CDR masih "-")
    | Use case: Melihat profile (FR-22), Keluar dari akun (FR-23)
    | Controller: profil_controller (ProfilController)
    */
    Route::get('/profil', [ProfilController::class, 'show'])->name('profil-akun');
    Route::get('/profil/keluar', [ProfilController::class, 'konfirmasi_keluar'])->name('keluar-akun'); // tambahan: dialog konfirmasi keluar
    Route::view('/profil/pengaturan', 'profil.pengaturan-akun')->name('pengaturan-akun');

    /*
    | PIC: Ahmad 'Aaqila Akbar
    | Use case: Menghubungi bantuan (FR-24)
    | Controller: bantuan_controller (BantuanController)
    */
    Route::get('/profil/bantuan', [BantuanController::class, 'index'])->name('pusat-bantuan');
});
