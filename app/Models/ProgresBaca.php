<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProgresBaca extends Model
{
    protected $table = 'progres_baca';

    protected $fillable = [
        'user_id',
        'user_type',
        'materi_id',
        'attachment_id',
        'halaman_terakhir',
        'total_halaman',
        'selesai',
        'terakhir_dibaca',
    ];

    protected $casts = [
        'selesai' => 'boolean',
        'terakhir_dibaca' => 'datetime',
        'halaman_terakhir' => 'integer',
        'total_halaman' => 'integer',
    ];

    public function user()
    {
        return $this->morphTo();
    }

    public function materi()
    {
        return $this->belongsTo(MateriBelajar::class, 'materi_id');
    }

    public function attachment()
    {
        return $this->belongsTo(Attachment::class, 'attachment_id');
    }
}

