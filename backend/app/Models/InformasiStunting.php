<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InformasiStunting extends Model
{
    protected $table = 'informasi_stunting';
    protected $primaryKey = 'id_info';

    public $timestamps = false;

    protected $fillable = [
        'nama_info',
        'isi_info',
        'kategori',
        'link_video',
    ];
}