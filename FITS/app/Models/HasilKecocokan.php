<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: hasil_kecocokan
class HasilKecocokan extends Model
{
    protected $table = 'hasil_kecocokan';
    protected $primaryKey = 'id_hasil';
    public $timestamps = false;
    protected $guarded = ['id_hasil'];

    public function pengguna()
    {
        return $this->belongsTo(AkunPengguna::class, 'id_pengguna');
    }

    public function laporanTemuan()
    {
        return $this->belongsTo(LaporanTemuan::class, 'id_laporan_temuan');
    }
}
