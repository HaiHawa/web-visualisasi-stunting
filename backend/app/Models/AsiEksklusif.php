<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AsiEksklusif extends Model
{
    protected $table = 'asi_eksklusif';
    protected $primaryKey = 'id_asi';
    public $timestamps = false;

    protected $fillable = [
        'id_tahun',
        'id_kab',
        'jml_bayi',
        'jml_diberi_asi',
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