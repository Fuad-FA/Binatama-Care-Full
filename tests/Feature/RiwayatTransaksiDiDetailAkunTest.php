<?php

namespace Tests\Feature;

use App\Models\Patient;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RiwayatTransaksiDiDetailAkunTest extends TestCase
{
    use RefreshDatabase;

    private function buatTransaksi(User $petugas, Patient $pasien): Transaction
    {
        $this->actingAs($petugas);
        $items = Service::where('harga', '>', 0)->take(2)->get()
            ->map(fn ($s) => ['type' => 'service', 'id' => $s->id, 'qty' => 1])->all();
        $this->post('/staff/transactions', ['patient_id' => $pasien->id, 'diskon' => 0, 'items' => $items]);

        return Transaction::where('user_id', $petugas->id)->latest('id')->first();
    }

    public function test_admin_melihat_riwayat_transaksi_guru_di_halaman_detail_akun(): void
    {
        $this->seed();
        $admin = User::create(['name' => 'Admin', 'username' => 'admin_uji', 'password' => Hash::make('x'),
            'role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $guru = User::create(['name' => 'Alex Guru', 'username' => 'alex', 'password' => Hash::make('x'),
            'role' => 'guru', 'is_active' => true, 'must_change_password' => false]);
        $pasien = Patient::create(['nama' => 'Nadia', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => now()->subYears(10)->toDateString(), 'created_by' => $guru->id]);

        $trx = $this->buatTransaksi($guru, $pasien);

        $r = $this->actingAs($admin)->get(route('admin.users.show', $guru));
        $r->assertOk();
        $r->assertSee('Riwayat Transaksi');
        $r->assertSee($trx->no_transaksi);
        $r->assertSee($pasien->nama);
        $r->assertSee($trx->totalFormatted(), false);
    }

    public function test_admin_tanpa_transaksi_menampilkan_pesan_kosong(): void
    {
        $this->seed();
        $admin = User::create(['name' => 'Admin', 'username' => 'admin_uji', 'password' => Hash::make('x'),
            'role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $siswa = User::create(['name' => 'Budi Siswa', 'username' => 's001', 'barcode' => 'S001', 'password' => Hash::make('x'),
            'role' => 'siswa', 'is_active' => true, 'must_change_password' => false]);

        $r = $this->actingAs($admin)->get(route('admin.users.show', $siswa));
        $r->assertOk();
        $r->assertSee('Belum ada transaksi.');
    }

    public function test_admin_bisa_membuka_detail_transaksi_milik_guru_lain(): void
    {
        $this->seed();
        $admin = User::create(['name' => 'Admin', 'username' => 'admin_uji', 'password' => Hash::make('x'),
            'role' => 'admin', 'is_active' => true, 'must_change_password' => false]);
        $guru = User::create(['name' => 'Alex Guru', 'username' => 'alex', 'password' => Hash::make('x'),
            'role' => 'guru', 'is_active' => true, 'must_change_password' => false]);
        $pasien = Patient::create(['nama' => 'Nadia', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => now()->subYears(10)->toDateString(), 'created_by' => $guru->id]);

        $trx = $this->buatTransaksi($guru, $pasien);

        // Sebelum perbaikan ini ditolak 403, padahal cetak nota sudah mengizinkan admin.
        $r = $this->actingAs($admin)->get(route('staff.transactions.show', $trx));
        $r->assertOk();
        $r->assertSee($trx->no_transaksi);
    }

    public function test_guru_lain_tetap_tidak_boleh_membuka_transaksi_bukan_miliknya(): void
    {
        $this->seed();
        $guruA = User::create(['name' => 'Guru A', 'username' => 'gurua', 'password' => Hash::make('x'),
            'role' => 'guru', 'is_active' => true, 'must_change_password' => false]);
        $guruB = User::create(['name' => 'Guru B', 'username' => 'gurub', 'password' => Hash::make('x'),
            'role' => 'guru', 'is_active' => true, 'must_change_password' => false]);
        $pasien = Patient::create(['nama' => 'Nadia', 'jenis_kelamin' => 'P',
            'tanggal_lahir' => now()->subYears(10)->toDateString(), 'created_by' => $guruA->id]);

        $trx = $this->buatTransaksi($guruA, $pasien);

        $r = $this->actingAs($guruB)->get(route('staff.transactions.show', $trx));
        $r->assertForbidden();
    }
}
