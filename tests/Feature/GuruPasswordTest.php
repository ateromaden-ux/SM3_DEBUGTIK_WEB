<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\SuperAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GuruPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_open_manage_guru_page_and_create_guru()
    {
        $this->withSession(['is_super_admin' => true])
            ->get(route('admin.guru.index'))
            ->assertRedirect(route('admin.dashboard'));

        $this->withSession(['is_super_admin' => true])
            ->followingRedirects()
            ->get(route('admin.guru.index'))
            ->assertOk()
            ->assertSee('Manajemen Akun Guru')
            ->assertSee('Tambah Pengajar Baru');

        $this->post(route('admin.guru.store'), [
            'name' => 'Guru Baru',
            'email' => 'guru-baru@test.com',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'Sekolah Berbeda',
            'mata_pelajaran' => 'Mata Pelajaran Berbeda',
        ])->assertRedirect();

        $guru = Guru::where('email', 'guru-baru@test.com')->firstOrFail();
        $this->assertSame('teacher', $guru->role);
        $this->assertTrue(Hash::check('password123', $guru->password));
        $this->assertSame(Guru::FIXED_SCHOOL, $guru->sekolah);
        $this->assertSame(Guru::FIXED_SUBJECT, $guru->mata_pelajaran);
    }

    public function test_admin_can_change_guru_password()
    {
        $admin = SuperAdmin::create(['username' => 'admin', 'password' => Hash::make('password')]);
        $guru = Guru::create([
            'name' => 'Guru Test',
            'email' => 'guru@test.com',
            'password' => 'password123',
            'role' => 'teacher',
            'sekolah' => 'SMA Test',
            'active' => true,
        ]);

        $this->withSession(['is_super_admin' => true])
            ->putJson(route('admin.guru.password', $guru->id), [
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertJson(['success' => true]);

        $this->assertTrue(Hash::check('newpassword123', $guru->fresh()->password));
    }
}
