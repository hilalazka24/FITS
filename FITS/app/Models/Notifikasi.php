<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: notifikasi
class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'id_notifikasi';
    public $timestamps = false;
    protected $guarded = ['id_notifikasi'];

    protected $casts = ['waktu' => 'datetime', 'sudah_dibaca' => 'boolean'];

    public function pengguna()
    {
        return $this->belongsTo(AkunPengguna::class, 'id_pengguna');
    }
}
