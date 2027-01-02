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
- **AI Assist**: cari barang dari foto. Jenis dan warna barang dikenali dengan *computer vision* langsung di browser.
- **Klaim barang** dengan pertanyaan verifikasi, bukti kepemilikan, dan kode klaim.
- **Riwayat status laporan dan notifikasi.**

## Teknologi

| Bagian | Teknologi |
|---|---|
| Backend | Laravel 13, PHP 8.4 |
| Tampilan | Blade, CSS, dan JavaScript |
| Database | PostgreSQL di Supabase |
| Penyimpanan foto | Supabase Storage |
| AI Assist | MobileCLIP-S0 dengan ONNX Runtime Web |
| Peta | OpenStreetMap dan Nominatim |

## Anggota Kelompok

| Nama | NRP | Bagian |
|---|---|---|
| Alwida Rahmat | 5026241090 | Klaim barang dan notifikasi |
| Miftahul Arifin Sofyan | 5026241162 | Login MyITS SSO, daftar laporan, dan riwayat status laporan |
| Adelia Maritza Rani | 5026241120 | Lapor kehilangan dan beranda |
| Ahmad 'Aaqila Akbar | 5026241128 | Lapor temuan, pos penyerahan, profil, dan pusat bantuan |
| Athallah Hilman Hilalazka | 5026241145 | Barang temuan, filter, dan AI Assist |

## Cara Menggunakan Aplikasi

### Yang perlu disiapkan

- HP atau laptop dengan browser terbaru dan koneksi internet
- Akun MyITS (NRP atau email ITS)
- Izin kamera dan lokasi di browser, jika ingin memotret barang langsung atau memakai lokasi saat ini

### 1. Masuk

1. Buka aplikasi FITS di browser.
2. Tekan **Masuk dengan MyITS**.
3. Isi NRP atau email ITS dan password, lalu tekan **Login**.

Selama MyITS SSO belum terhubung, aplikasi memakai mode simulasi. Hanya akun yang sudah terdaftar di FITS yang bisa masuk. **Jangan memakai password MyITS yang asli**, karena password boleh diisi apa saja.

### 2. Melaporkan barang hilang

1. Di Beranda, tekan **Lapor Hilang**.
2. Isi nama barang, kategori, lokasi terakhir terlihat, dan tanggal hilang. Foto boleh ditambahkan jika ada.
3. Tekan **Lanjut**, lalu isi deskripsi dan pertanyaan verifikasi.
4. Tekan **Kirim Laporan**.

### 3. Melaporkan barang temuan

1. Di Beranda, tekan **Lapor Temuan**.
2. Foto barangnya dengan **Ambil Foto**, atau pilih foto **Dari Galeri**.
3. Isi nama barang, kategori, lokasi, dan tanggal ditemukan. Lokasi bisa dipilih lewat peta.
4. Buat **2 pertanyaan verifikasi** beserta jawabannya. Pilih ciri yang tidak terlihat di foto, misalnya isi dompet.
5. Periksa kembali laporannya, lalu tekan **Kirim Laporan**.
6. Serahkan barang ke pos yang ditampilkan.

### 4. Mencari barang

Buka menu **Temuan**, lalu pilih salah satu cara:

- **Kata kunci atau kategori:** ketik nama barang atau pilih kategorinya.
- **Filter:** saring berdasarkan kategori, lokasi, tanggal, dan status, lalu tekan **Terapkan Filter**.
- **AI Assist:** unggah foto barang yang mirip. Aplikasi mengenali jenis dan warnanya, lalu tekan **Lihat Barang yang Cocok**. Jika tebakannya salah, pilih jenis atau warna lain.

AI Assist mengunduh data sekitar 23 MB saat pertama kali dipakai. Foto diproses di perangkatmu dan tidak dikirim ke server.

### 5. Mengajukan klaim

1. Buka **Detail** barang, lalu tekan **Ajukan Klaim**.
2. Jawab pertanyaan verifikasi dari penemu barang, lalu tekan **Kirim Verifikasi**.
3. Unggah bukti kepemilikan jika ada, centang **Pernyataan Kejujuran**, lalu lanjutkan.
4. Simpan **kode klaim** yang muncul.
5. Ambil barang di pos sebelum batas waktunya dengan menunjukkan kode klaim dan KTM.

Barang yang kamu laporkan sendiri tidak bisa kamu klaim. Setelah 3 kali gagal verifikasi untuk barang yang sama, datanglah ke pos untuk verifikasi langsung.

### 6. Memantau laporan

Buka menu **Laporan** untuk melihat semua laporanmu dan riwayat statusnya.

| Status | Artinya |
|---|---|
| Diverifikasi | Laporan masih aktif |
| Selesai | Barang temuan sudah berhasil diklaim |

Kabar terbaru, misalnya saat barang temuanmu diklaim, muncul di **Notifikasi**. Jika butuh bantuan, buka **Profil** lalu pilih pusat bantuan.

## Lisensi Pihak Ketiga

- Data peta © kontributor [OpenStreetMap](https://www.openstreetmap.org/copyright).
- Model MobileCLIP dari Apple dipakai untuk keperluan akademik non-komersial.
- [Laravel](https://laravel.com) dan [ONNX Runtime](https://onnxruntime.ai) berlisensi MIT.
- Foto contoh laporan berlisensi [CC BY 2.0](https://creativecommons.org/licenses/by/2.0/): roland ([1](https://www.flickr.com/photos/35034347371@N01/3970533249), [2](https://www.flickr.com/photos/35034347371@N01/3970533007)), [Bernt Rostad](https://www.flickr.com/photos/67975030@N00/8377710402), [Symic](https://www.flickr.com/photos/73344134@N00/32011190080), dan [microsiervos](https://www.flickr.com/photos/127580645@N07/15350193299).
