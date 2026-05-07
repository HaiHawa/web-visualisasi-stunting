<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Tahun;
use App\Models\KabupatenKota;

class DesaUci extends Model
{
    protected $table = 'desa_uci';
    protected $primaryKey = 'id_desa';
    public $timestamps = false;

    protected $fillable = [
        'id_tahun',
        'id_kab',
        'jml_desa_uci',
        'persentase',
    ];

    public function tahun()
    {
        return $this->belongsTo(Tahun::class, 'id_tahun', 'id_tahun');
    }

    public function kabupaten()
    {
        return $this->belongsTo(KabupatenKota::class, 'id_kab', 'id_kab');
    }
}