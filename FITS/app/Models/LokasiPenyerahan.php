<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: lokasi_penyerahan
class LokasiPenyerahan extends Model
{
    protected $table = 'lokasi_penyerahan';
    protected $primaryKey = 'id_lokasi';
    public $timestamps = false;
    protected $guarded = ['id_lokasi'];
}
