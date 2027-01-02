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

    // Kirim notifikasi baru ke seorang pengguna.
    public static function kirim(int $idPengguna, string $judul, string $pesan): self
    {
        return self::create([
            'id_pengguna' => $idPengguna,
            'judul' => $judul,
            'pesan' => $pesan,
            'waktu' => now(),
        ]);
    }

    public function pengguna()
    {
        return $this->belongsTo(AkunPengguna::class, 'id_pengguna');
    }
}
