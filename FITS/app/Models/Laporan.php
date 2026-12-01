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

    // Laporan aktif selama 15 hari sejak dibuat (bisa diperpanjang).
    public const MASA_AKTIF_HARI = 15;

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

    // Alamat foto pertama untuk ditampilkan di halaman (gambar pengganti jika belum ada foto).
    public function urlFoto(): string
    {
        $foto = $this->foto->first();

        if ($foto && file_exists(public_path('storage/' . $foto->url_foto))) {
            return 'storage/' . $foto->url_foto;
        }

        return 'images/tanpa-foto.svg';
    }
}
