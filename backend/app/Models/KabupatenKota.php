<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KabupatenKota extends Model
{
    protected $table = 'kabupaten_kota';
    protected $primaryKey = 'id_kab';
    public $timestamps = false;

    protected $fillable = [
        'nama_kabkota',
        'jml_desa',
    ];
}