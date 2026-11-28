<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class NoStoreCacheTest extends TestCase
{
    use RefreshDatabase;

    private function assertNoStore($response): void
    {
        $cc = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cc);
        $this->assertStringContainsString('no-cache', $cc);
        $this->assertStringContainsString('must-revalidate', $cc);
    }

    public function test_halaman_login_dan_landing_tidak_disimpan_cache(): void
    {
        foreach (['/staff', '/staff/login', '/student/auth', '/sik-admin-secure/login', '/portal', '/portal/login'] as $url) {
            $this->assertNoStore($this->get($url));
        }
    }

    public function test_dashboard_staf_tidak_disimpan_cache(): void
    {
        $guru = User::create(['name' => 'g', 'username' => 'g', 'password' => Hash::make('x'), 'role' => 'guru',
            'is_active' => true, 'must_change_password' => false]);
        $r = $this->actingAs($guru)->get('/staff/dashboard');
        $r->assertOk();
        $this->assertNoStore($r);
    }

    public function test_dashboard_admin_tidak_disimpan_cache(): void
    {
        $this->seed();
        $admin = User::where('role', 'admin')->first();
        $r = $this->actingAs($admin)->get('/admin/dashboard');
        $r->assertOk();
        $this->assertNoStore($r);
    }

    public function test_dashboard_pasien_tidak_disimpan_cache(): void
    {
        $guru = User::create(['name' => 'g', 'username' => 'g', 'password' => Hash::make('x'), 'role' => 'guru',
            'is_active' => true, 'must_change_password' => false]);
        $pasien = Patient::create(['nama' => 'Uji', 'created_by' => $guru->id]);
        $r = $this->withSession(['patient_id' => $pasien->id, 'patient_name' => $pasien->nama])->get('/portal/dashboard');
        $r->assertOk();
        $this->assertNoStore($r);
    }

    public function test_setelah_logout_halaman_dilindungi_dialihkan_ke_login(): void
    {
        $guru = User::create(['name' => 'g', 'username' => 'g', 'password' => Hash::make('x'), 'role' => 'guru',
            'is_active' => true, 'must_change_password' => false]);
        $this->actingAs($guru)->post('/logout');
        $this->assertGuest();
        $this->get('/staff/dashboard')->assertRedirect(route('login.guru'));
    }
}
