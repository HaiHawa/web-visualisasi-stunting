<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use App\Models\Tahun;
use App\Models\KabupatenKota;

class Sanitasi extends Model
{
    protected $table = 'sanitasi';
    protected $primaryKey = 'id_sanitasi';
    public $timestamps = false;

    protected $fillable = [
        'id_tahun',
        'id_kab',
        'jml_kk',
        'jml_akses_jamban',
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