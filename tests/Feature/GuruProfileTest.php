<?php

namespace Tests\Feature;

use App\Models\Guru;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_can_save_nip_in_profile(): void
    {
        $guru = Guru::create([
            'name' => 'Guru Test',
            'email' => 'guru-profile@test.com',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'SMA Test',
            'active' => true,
        ]);

        $this->actingAs($guru, 'guru')
            ->postJson(route('pengaturan.profil'), [
                'name' => 'Guru Test',
                'nip' => '198512051234567890',
                'sekolah' => 'SMA Test',
                'mata_pelajaran' => 'TIK',
                'no_hp' => '081234567890',
                'tahun_ajaran' => '2026/2027',
                'semester' => 'Ganjil',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('198512051234567890', $guru->fresh()->nip);
    }

    public function test_teacher_cannot_change_fixed_school_or_subject_in_profile(): void
    {
        $guru = Guru::create([
            'name' => 'Guru Test',
            'email' => 'guru-fixed-profile@test.com',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'SMA Test',
            'mata_pelajaran' => 'TIK',
            'active' => true,
        ]);

        $this->actingAs($guru, 'guru')
            ->postJson(route('pengaturan.profil'), [
                'name' => 'Guru Test',
                'sekolah' => 'Sekolah Berbeda',
                'mata_pelajaran' => 'Mata Pelajaran Berbeda',
                'tahun_ajaran' => '2026/2027',
                'semester' => 'Ganjil',
            ])
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame(Guru::FIXED_SCHOOL, $guru->fresh()->sekolah);
        $this->assertSame(Guru::FIXED_SUBJECT, $guru->fresh()->mata_pelajaran);
    }
}
