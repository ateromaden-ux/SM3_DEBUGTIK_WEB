<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Notifications\Notifiable;

class Student extends Model
{
    use HasFactory, Notifiable, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'kelas',
        'no_hp',
        'foto_profil',
        'active',
        'last_login',
    ];

    /**
     * The attributes that should be hidden for arrays.
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     */
    protected $casts = [
        'active'     => 'boolean',
        'last_login' => 'datetime',
    ];

    /**
     * Mutator: hash password sebelum disimpan ke DB.
     */
    public function setPasswordAttribute(string $value): void
    {
        // Kalau belum di-hash (belum diawali $2y$), baru hash
        if (! str_starts_with($value, '$2y$')) {
            $this->attributes['password'] = bcrypt($value);
        } else {
            $this->attributes['password'] = $value;
        }
    }

    // ─── Token API (sama pola dengan User) ────────────────────────────────────

    public function apiTokens()
    {
        return $this->morphMany(ApiToken::class, 'tokenable');
    }

    /**
     * Buat token baru, simpan ke api_tokens, update last_login.
     * Returns plaintext token (hanya dikirim sekali ke client).
     */
    public function createApiToken(string $name = 'student-app'): string
    {
        $plaintext = ApiToken::generate();

        $this->apiTokens()->create([
            'name'      => $name,
            'token'     => hash('sha256', $plaintext),
            'abilities' => '*',
        ]);

        $this->update(['last_login' => now()]);

        return $plaintext;
    }

    // ─── Relasi Nilai & Progress ──────────────────────────────────────────────

    public function progressBelajar()
    {
        return $this->hasMany(ProgressBelajar::class, 'user_id')->where('user_type', self::class);
    }

    public function riwayatNilai()
    {
        return $this->hasMany(RiwayatNilai::class, 'user_id')->where('user_type', self::class);
    }
}
