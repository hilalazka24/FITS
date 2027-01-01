# FITS — Find Items in ITS

FITS adalah platform *lost and found* terpadu untuk sivitas akademika Institut Teknologi Sepuluh Nopember (ITS). Pengguna dapat melaporkan barang hilang dan barang temuan, mencari barang, mengajukan klaim kepemilikan, serta memantau status laporan dan notifikasi.

Proyek ini dikembangkan untuk mata kuliah **Perancangan dan Pengembangan Perangkat Lunak (PPPL)** dengan **ICONIX Process**, yang mencakup pemodelan use case, robustness analysis, sequence diagram, dan implementasi.

## Fitur

- **Login MyITS SSO.** Selama kredensial SSO belum diisi, aplikasi memakai mode simulasi login.
- **Beranda** berisi ringkasan aktivitas pengguna.
- **Lapor kehilangan dan lapor temuan**, lengkap dengan foto barang.
- **Peta pemilih lokasi** untuk menandai tempat barang hilang atau ditemukan.
- **Pos penyerahan barang** (*drop-off*) untuk barang temuan.
- **Pencarian barang temuan** berdasarkan kata kunci, kategori, dan filter.
- **AI Filter**: cari barang dari foto. Jenis dan warna barang dikenali dengan *computer vision* langsung di browser.
- **Klaim barang** dengan pertanyaan verifikasi, bukti kepemilikan, dan kode klaim.
- **Riwayat status laporan dan notifikasi.**

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.4 |
| Tampilan | Blade, CSS, dan JavaScript |
| Database | PostgreSQL di Supabase |
| Penyimpanan foto | Supabase Storage |
| AI Filter | MobileCLIP-S0 dengan ONNX Runtime Web |
| Peta | OpenStreetMap dan Nominatim |

## Anggota Kelompok

| Nama | NRP | Bagian |
|---|---|---|
| Alwida Rahmat | 5026241090 | Klaim barang dan notifikasi |
| Miftahul Arifin Sofyan | 5026241162 | Login MyITS SSO, daftar laporan, dan riwayat status laporan |
| Adelia Maritza Rani | 5026241120 | Lapor kehilangan dan beranda |
| Ahmad 'Aaqila Akbar | 5026241128 | Lapor temuan, pos penyerahan, profil, dan pusat bantuan |
| Athallah Hilman Hilalazka | 5026241145 | Barang temuan, filter, dan AI Filter |

## Struktur Repo

Aplikasi Laravel berada di folder [`FITS`](FITS). Semua perintah di bawah dijalankan dari folder tersebut.

## Cara Menjalankan

### Prasyarat

- PHP 8.4 dengan ekstensi `pdo_pgsql`, `mbstring`, `curl`, dan `fileinfo`
- Composer
- Akses ke project Supabase tim

### Langkah instalasi

1. Masuk ke folder aplikasi dan pasang dependensi:

   ```powershell
   cd FITS
   composer install
   ```

2. Buat file `.env` dan kunci aplikasi:

   ```powershell
   Copy-Item .env.example .env
   php artisan key:generate
   ```

3. Isi bagian berikut di `.env`. Data koneksi database ada di Supabase, menu **Connect**:

   ```env
   DB_CONNECTION=pgsql
   DB_HOST=
   DB_PORT=
   DB_DATABASE=
   DB_USERNAME=
   DB_PASSWORD=

   SESSION_DRIVER=file
   CACHE_STORE=file

   SUPABASE_URL=
   SUPABASE_SERVICE_KEY=
   SUPABASE_BUCKET=foto-barang
   ```

   Jika `SUPABASE_SERVICE_KEY` kosong, foto baru hanya tersimpan di komputer masing-masing.

4. Siapkan penyimpanan foto dan jalankan aplikasi:

   ```powershell
   php artisan storage:link
   php artisan serve
   ```

5. Buka <http://127.0.0.1:8000>.

Pada mode simulasi, login memakai NRP atau email yang sudah terdaftar di tabel `akun_pengguna`.

> **Penting:** jangan pernah meng-commit file `.env` atau membagikan `SUPABASE_SERVICE_KEY` secara terbuka.

### Catatan

- Tabel aplikasi sudah tersedia di database Supabase tim, jadi `php artisan migrate` tidak perlu dijalankan.
- AI Filter mengunduh model sekitar 23 MB saat pertama kali dipakai, sehingga membutuhkan koneksi internet.
- Setelah mengubah `.env`, jalankan `php artisan config:clear`.

## Menjalankan Tes

```powershell
php artisan test
```

## Lisensi Pihak Ketiga

- Data peta © kontributor [OpenStreetMap](https://www.openstreetmap.org/copyright).
- Model MobileCLIP dari Apple dipakai untuk keperluan akademik non-komersial.
- [Laravel](https://laravel.com) dan [ONNX Runtime](https://onnxruntime.ai) berlisensi MIT.
- Foto contoh laporan berlisensi [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/): roland ([1](https://www.flickr.com/photos/35034347371@N01/3970533249), [2](https://www.flickr.com/photos/35034347371@N01/3970533007)), [Bernt Rostad](https://www.flickr.com/photos/67975030@N00/8377710402), [Symic](https://www.flickr.com/photos/73344134@N00/32011190080), dan [microsiervos](https://www.flickr.com/photos/127580645@N07/15350193299).
