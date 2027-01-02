<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: laporan_kehilangan
class LaporanKehilangan extends Model
{
    protected $table = 'laporan_kehilangan';
    protected $primaryKey = 'id_laporan';
    public $timestamps = false;
    protected $guarded = [];

    public $incrementing = false; // id_laporan diambil dari tabel laporan
    protected $casts = ['tanggal_hilang' => 'date'];

    public function laporan()
    {
        return $this->belongsTo(Laporan::class, 'id_laporan');
    }
}
