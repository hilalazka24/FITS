<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: kategori_barang
class KategoriBarang extends Model
{
    protected $table = 'kategori_barang';
    protected $primaryKey = 'id_kategori';
    public $timestamps = false;
    protected $guarded = ['id_kategori'];

    public function laporan()
    {
        return $this->hasMany(Laporan::class, 'id_kategori');
    }
}
