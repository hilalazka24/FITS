<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: akun_pengguna
class AkunPengguna extends Model
{
    protected $table = 'akun_pengguna';
    protected $primaryKey = 'id_pengguna';
    public $timestamps = false;
    protected $guarded = ['id_pengguna'];

    public function laporan()
    {
        return $this->hasMany(Laporan::class, 'id_pengguna');
    }

    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'id_pengguna');
    }
}
