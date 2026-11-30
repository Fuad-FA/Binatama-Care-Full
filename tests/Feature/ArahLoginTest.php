<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ArahLoginTest extends TestCase
{
    use RefreshDatabase;

    private function buatUser(string $role): User
    {
        return User::create([
            'name' => $role, 'username' => $role === 'siswa' ? null : $role, 'barcode' => $role === 'siswa' ? 'BC-001' : null,
            'password' => Hash::make('rahasia123'), 'role' => $role,
            'is_active' => true, 'must_change_password' => false,
        ]);
    }

    private function loginDanLogout(string $role): void
    {
        $this->buatUser($role);
        $url  = ['guru' => '/staff/login', 'siswa' => '/student/auth', 'admin' => '/sik-admin-secure/login'][$role];
        $data = $role === 'siswa'
            ? ['barcode' => 'BC-001', 'password' => 'rahasia123']
            : ['username' => $role, 'password' => 'rahasia123'];

        // Login: server harus menitipkan cookie peran ke browser
        $this->post($url, $data)->assertRedirect()->assertCookie('login_role', $role);
        $this->assertAuthenticated();
        $this->post('/logout');
        $this->assertGuest();

        // Klien uji tidak menyimpan cookie sendiri, jadi cookie dari browser ditiru di sini
        $this->withCookie('login_role', $role);
    }

    public function test_siswa_yang_logout_diarahkan_ke_login_siswa(): void
    {
        $this->loginDanLogout('siswa');
        $this->get('/staff/dashboard')->assertRedirect(route('login.siswa'));
        $this->get('/staff/patients')->assertRedirect(route('login.siswa'));
    }

    public function test_guru_yang_logout_diarahkan_ke_login_guru(): void
    {
        $this->loginDanLogout('guru');
        $this->get('/staff/dashboard')->assertRedirect(route('login.guru'));
    }

    public function test_admin_yang_logout_diarahkan_ke_login_admin_untuk_semua_halaman(): void
    {
        $this->loginDanLogout('admin');
        $this->get('/admin/dashboard')->assertRedirect(route('login.admin'));
        $this->get('/staff/patients')->assertRedirect(route('login.admin'));
    }

    public function test_tanpa_cookie_halaman_staf_ke_login_guru_dan_admin_ke_login_admin(): void
    {
        $this->get('/staff/dashboard')->assertRedirect(route('login.guru'));
        $this->get('/admin/dashboard')->assertRedirect(route('login.admin'));
    }

    public function test_cookie_palsu_tidak_memberi_akses(): void
    {
        $this->withCookie('login_role', 'admin')->get('/admin/dashboard')->assertRedirect(route('login.admin'));
        $this->assertGuest();
    }
}
