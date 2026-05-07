<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Stunting extends Model
{
    protected $table = 'stunting';
    protected $primaryKey = 'id_stunting';

    public $timestamps = false;

    protected $fillable = [
        'id_tahun',
        'id_kab',
        'jml_balita_diukur',
        'jml_balita_stunting',
        'persentase'
    ];

    public function tahun()
    {
        return $this->belongsTo(Tahun::class, 'id_tahun');
    }

    public function kabupaten()
    {
        return $this->belongsTo(KabupatenKota::class, 'id_kab');
    }
}
    