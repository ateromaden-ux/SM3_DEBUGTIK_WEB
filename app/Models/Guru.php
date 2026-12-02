<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * @property string $name
 * @property string $password
 * @property string|null $foto_profil
 * @property string|null $tahun_ajaran
 * @property string|null $semester
 */
class Guru extends Authenticatable
{
    use HasFactory, Notifiable;

    public const FIXED_SCHOOL = 'SMAN 1 KENCONG';
    public const FIXED_SUBJECT = 'informatika';

    protected $fillable = [
        'name', 'email', 'password', 'role', 'nip',
        'sekolah', 'foto_profil', 'tahun_ajaran', 'semester',
        'mata_pelajaran', 'no_hp', 'active', 'last_login',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'active' => 'boolean',
        'last_login' => 'datetime',
        'password' => 'hashed',
    ];

    protected static function booted(): void
    {
        static::saving(function (Guru $guru): void {
            $guru->sekolah = self::FIXED_SCHOOL;
            $guru->mata_pelajaran = self::FIXED_SUBJECT;
        });
    }

    public function materisBelajar()
    {
        return $this->hasMany(MateriBelajar::class);
    }

    // Relasi ke token API
    public function apiTokens()
    {
        return $this->morphMany(ApiToken::class, 'tokenable');
    }

    public function createApiToken(string $name = 'android-app'): string
    {
        $plaintext = ApiToken::generate();

        $this->apiTokens()->create([
            'name' => $name,
            'token' => hash('sha256', $plaintext),
            'abilities' => '*',
        ]);

        $this->update(['last_login' => now()]);

        return $plaintext;
    }
}
