<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: riwayat_laporan
class RiwayatLaporan extends Model
{
    protected $table = 'riwayat_laporan';
    protected $primaryKey = 'id_riwayat';
    public $timestamps = false;
    protected $guarded = ['id_riwayat'];

    protected $casts = ['waktu' => 'datetime'];

    public function laporan()
    {
        return $this->belongsTo(Laporan::class, 'id_laporan');
    }
}
