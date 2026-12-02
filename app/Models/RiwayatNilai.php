<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatNilai extends Model
{
    protected $table = 'riwayat_nilai';

    protected $fillable = [
        'user_id',
        'user_type',
        'materi_id',
        'kuis_settings_id',
        'total_soal',
        'jenis',
        'nilai',
        'percobaan_ke',
        'jawaban_detail',
    ];

    protected $casts = [
        'total_soal' => 'integer',
        'jawaban_detail' => 'array',
    ];

    public function user()
    {
        return $this->morphTo(__FUNCTION__, 'user_type', 'user_id');
    }

    public function materi()
    {
        return $this->belongsTo(MateriBelajar::class, 'materi_id');
    }

    public function kuisSettings()
    {
        return $this->belongsTo(KuisSettings::class, 'kuis_settings_id');
    }
}
