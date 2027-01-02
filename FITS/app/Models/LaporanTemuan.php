<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: laporan_temuan
class LaporanTemuan extends Model
{
    protected $table = 'laporan_temuan';
    protected $primaryKey = 'id_laporan';
    public $timestamps = false;
    protected $guarded = [];

    public $incrementing = false; // id_laporan diambil dari tabel laporan
    protected $casts = ['tanggal_temu' => 'date'];

    public function laporan()
    {
        return $this->belongsTo(Laporan::class, 'id_laporan');
    }

    public function lokasiPenyerahan()
    {
        return $this->belongsTo(LokasiPenyerahan::class, 'id_lokasi_penyerahan');
    }

    public function klaim()
    {
        return $this->hasMany(KlaimBarang::class, 'id_laporan_temuan');
    }
}
