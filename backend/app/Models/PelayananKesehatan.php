<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PelayananKesehatan extends Model
{
    protected $table = 'pelayanan_kesehatan';
    protected $primaryKey = 'id_pelayanan';
    public $timestamps = false;

    protected $fillable = [
        'id_tahun',
        'id_kab',
        'jml_balita',
        'jml_balita_sehat',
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
