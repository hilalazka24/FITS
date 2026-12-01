<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: pertanyaan_verifikasi
class PertanyaanVerifikasi extends Model
{
    protected $table = 'pertanyaan_verifikasi';
    protected $primaryKey = 'id_pertanyaan';
    public $timestamps = false;
    protected $guarded = ['id_pertanyaan'];

    public function laporan()
    {
        return $this->belongsTo(Laporan::class, 'id_laporan');
    }
}
