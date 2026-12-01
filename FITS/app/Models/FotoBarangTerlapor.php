<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: foto_barang_terlapor
class FotoBarangTerlapor extends Model
{
    protected $table = 'foto_barang_terlapor';
    protected $primaryKey = 'id_foto';
    public $timestamps = false;
    protected $guarded = ['id_foto'];

    public function laporan()
    {
        return $this->belongsTo(Laporan::class, 'id_laporan');
    }
}
