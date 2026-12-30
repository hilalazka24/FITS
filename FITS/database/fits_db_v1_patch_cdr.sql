-- by Athallah Hilman Hilalazka
-- Patch penyesuaian CDR. Jalankan SEKALI di Supabase (SQL Editor) setelah semua PR perbaikan masuk.
--
-- CDR: "Fitur perpanjangan laporan dihapus. Laporan tetap aktif sampai barangnya ditemukan."
-- Versi lama menutup laporan otomatis setelah 15 hari (riwayat "Ditutup Otomatis").
-- Laporan yang tertutup dengan cara itu dibuka kembali.
UPDATE laporan
SET status = 'Aktif'
WHERE status = 'Selesai'
  AND id_laporan IN (SELECT id_laporan FROM riwayat_laporan WHERE status = 'Ditutup Otomatis');

INSERT INTO riwayat_laporan (id_laporan, status, keterangan)
SELECT DISTINCT id_laporan, 'Dibuka Kembali', 'Laporan aktif sampai barang ditemukan (sesuai CDR)'
FROM riwayat_laporan
WHERE status = 'Ditutup Otomatis';

-- Cek data master yang dipakai aplikasi (kategori, pos, FAQ). Semua pilihan di aplikasi
-- diambil dari tabel ini, jadi tambah/ubah/hapus kategori cukup lewat tabel kategori_barang.
SELECT id_kategori, nama_kategori FROM kategori_barang ORDER BY id_kategori;
SELECT id_lokasi, nama_pos, gedung FROM lokasi_penyerahan ORDER BY id_lokasi;
