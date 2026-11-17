<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatNilai extends Model
{
    protected $table = 'riwayat_nilai';

    protected $fillable = ['user_id', 'materi_id', 'jenis', 'nilai', 'percobaan_ke'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function materi()
    {
        return $this->belongsTo(MateriBelajar::class, 'materi_id');
    }
}
