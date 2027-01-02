<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: verifikasi_klaim_barang
class VerifikasiKlaimBarang extends Model
{
    protected $table = 'verifikasi_klaim_barang';
    protected $primaryKey = 'id_verifikasi';
    public $timestamps = false;
    protected $guarded = ['id_verifikasi'];

    public function klaim()
    {
        return $this->belongsTo(KlaimBarang::class, 'id_klaim');
    }
}
