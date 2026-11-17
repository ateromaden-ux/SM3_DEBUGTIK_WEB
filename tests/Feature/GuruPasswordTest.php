<?php

namespace Tests\Feature;

use App\Models\Guru;
use App\Models\SuperAdmin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GuruPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_change_guru_password()
    {
        $admin = SuperAdmin::create(['username' => 'admin', 'password' => \Hash::make('password')]);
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

        $this->assertTrue(\Hash::check('newpassword123', $guru->fresh()->password));
    }
}
