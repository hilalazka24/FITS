<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: klaim_barang
class KlaimBarang extends Model
{
    protected $table = 'klaim_barang';
    protected $primaryKey = 'id_klaim';
    public $timestamps = false;
    protected $guarded = ['id_klaim'];

    protected $casts = ['tanggal_klaim' => 'datetime', 'batas_pengambilan' => 'datetime'];

    public function laporanTemuan()
    {
        return $this->belongsTo(LaporanTemuan::class, 'id_laporan_temuan');
    }

    public function pengguna()
    {
        return $this->belongsTo(AkunPengguna::class, 'id_pengguna');
    }

    public function verifikasi()
    {
        return $this->hasOne(VerifikasiKlaimBarang::class, 'id_klaim');
    }
}
