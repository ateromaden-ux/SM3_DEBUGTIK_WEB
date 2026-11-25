<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatNilai extends Model
{
    protected $table = 'riwayat_nilai';

    protected $fillable = ['user_id', 'user_type', 'materi_id', 'jenis', 'nilai', 'percobaan_ke'];

    public function user()
    {
        return $this->morphTo(__FUNCTION__, 'user_type', 'user_id');
    }

    public function materi()
    {
        return $this->belongsTo(MateriBelajar::class, 'materi_id');
    }
}
