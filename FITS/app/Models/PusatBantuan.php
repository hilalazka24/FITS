<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Tabel: pusat_bantuan
class PusatBantuan extends Model
{
    protected $table = 'pusat_bantuan';
    protected $primaryKey = 'id_bantuan';
    public $timestamps = false;
    protected $guarded = ['id_bantuan'];
}
