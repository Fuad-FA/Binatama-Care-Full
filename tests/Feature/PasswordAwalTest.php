<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class PasswordAwalTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'username' => 'adm', 'must_change_password' => false]);
    }

    private function fileGuru(array $names): UploadedFile
    {
        $ss = new Spreadsheet();
        $ws = $ss->getActiveSheet();
        $ws->setTitle('GURU KARYAWAN');
        $ws->fromArray(['NO', 'NAMA', 'NIP', 'JABATAN'], null, 'A1');
        $r = 2;
        foreach ($names as $i => $n) {
            $ws->fromArray([$i + 1, $n, '', 'Guru'], null, 'A' . $r++);
        }
        $path = tempnam(sys_get_temp_dir(), 'imp') . '.xlsx';
        (new Xlsx($ss))->save($path);
        return new UploadedFile($path, 'guru.xlsx', null, null, true);
    }

    public function test_guru_manual_wajib_ganti_password(): void
    {
        $this->actingAs($this->admin())->post(route('admin.users.store'), [
            'name' => 'Budi Guru', 'username' => 'budi', 'password' => 'abcde', 'role' => 'guru',
        ])->assertRedirect();

        $this->assertTrue((bool) User::where('username', 'budi')->first()->must_change_password);
    }

    public function test_siswa_manual_wajib_ganti_password(): void
    {
        $this->actingAs($this->admin())->post(route('admin.users.store'), [
            'name' => 'Adi Siswa', 'password' => 'abcde', 'role' => 'siswa', 'barcode' => 'S001',
        ])->assertRedirect();

        $this->assertTrue((bool) User::where('username', 's001')->first()->must_change_password);
    }

    public function test_guru_import_bisa_login_password_default_lalu_wajib_ganti(): void
    {
        $this->actingAs($this->admin())->post(route('admin.import.post'), [
            'file' => $this->fileGuru(['Drs. Budi Santoso, M.Pd']), 'sheet' => 'guru',
        ])->assertRedirect();

        $u = User::where('role', 'guru')->first();
        $this->assertNotNull($u);
        $this->assertTrue((bool) $u->must_change_password);

        auth()->logout();
        $this->post(route('login.guru.post'), ['username' => $u->username, 'password' => 'password'])
            ->assertRedirect();
        $this->assertAuthenticatedAs($u);

        $this->get(route('staff.dashboard'))->assertRedirect(route('password.change'));
    }

    public function test_guru_manual_login_langsung_diarahkan_ganti_password(): void
    {
        $this->actingAs($this->admin())->post(route('admin.users.store'), [
            'name' => 'Budi Guru', 'username' => 'budi', 'password' => 'abcde', 'role' => 'guru',
        ]);
        auth()->logout();

        $this->post(route('login.guru.post'), ['username' => 'budi', 'password' => 'abcde']);
        $this->get(route('staff.dashboard'))->assertRedirect(route('password.change'));
    }

    public function test_reset_password_guru_wajib_ganti_dan_sesuai_petunjuk(): void
    {
        $g = User::factory()->create(['role' => 'guru', 'username' => 'g1', 'must_change_password' => false]);
        $this->actingAs($this->admin())->post(route('admin.users.reset-password', $g));
        $g->refresh();
        $this->assertTrue((bool) $g->must_change_password);
        $this->assertTrue(\Hash::check('password', $g->password));
    }

    public function test_login_guru_toleran_huruf_besar_dan_spasi(): void
    {
        User::factory()->create(['role' => 'guru', 'username' => 'budi_santoso', 'password' => 'password', 'must_change_password' => true]);

        $this->post(route('login.guru.post'), ['username' => ' Budi Santoso ', 'password' => 'password']);
        $this->assertAuthenticated();
    }
}
