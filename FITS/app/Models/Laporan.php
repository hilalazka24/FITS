<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: laporan
class Laporan extends Model
{
    protected $table = 'laporan';

    protected $primaryKey = 'id_laporan';

    public $timestamps = false;

    protected $guarded = ['id_laporan'];

    protected $casts = ['tanggal_dibuat' => 'datetime'];

    public function pengguna()
    {
        return $this->belongsTo(AkunPengguna::class, 'id_pengguna');
    }

    public function kategori()
    {
        return $this->belongsTo(KategoriBarang::class, 'id_kategori');
    }

    public function temuan()
    {
        return $this->hasOne(LaporanTemuan::class, 'id_laporan');
    }

    public function kehilangan()
    {
        return $this->hasOne(LaporanKehilangan::class, 'id_laporan');
    }

    public function foto()
    {
        return $this->hasMany(FotoBarangTerlapor::class, 'id_laporan');
    }

    public function pertanyaan()
    {
        return $this->hasMany(PertanyaanVerifikasi::class, 'id_laporan');
    }

    public function riwayat()
    {
        return $this->hasMany(RiwayatLaporan::class, 'id_laporan')->orderBy('waktu');
    }

    // Label status yang tampil di halaman: Diverifikasi, Ditemukan, atau Selesai.
    public function labelStatus(): string
    {
        // Sesuai CDR: laporan tetap aktif sampai barangnya ditemukan (tidak ada batas waktu/perpanjangan).
        if ($this->status === 'Selesai') {
            return 'Selesai';
        }

        if ($this->temuan?->status_klaim === 'Sudah Diklaim') {
            return 'Ditemukan';
        }

        return 'Diverifikasi';
    }

    // Lokasi temuan atau lokasi kehilangan, sesuai jenis laporan.
    public function lokasiBarang(): string
    {
        return $this->temuan?->lokasi_temuan ?? $this->kehilangan?->lokasi_kehilangan ?? '-';
    }

    // Alamat foto pertama untuk ditampilkan di halaman (gambar pengganti jika belum ada foto).
    public function urlFoto(): string
    {
        $foto = $this->foto->first();

        // Foto di Supabase Storage disimpan sebagai URL lengkap.
        if ($foto && str_starts_with($foto->url_foto, 'http')) {
            return $foto->url_foto;
        }

        if ($foto && file_exists(public_path('storage/'.$foto->url_foto))) {
            return 'storage/'.$foto->url_foto;
        }

        return 'images/tanpa-foto.svg';
    }
}
