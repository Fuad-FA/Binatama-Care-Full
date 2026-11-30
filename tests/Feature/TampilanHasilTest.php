<?php

namespace Tests\Feature;

use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TampilanHasilTest extends TestCase
{
    use RefreshDatabase;

    private $guru; private $pas; private $trx; private $rec;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        $this->guru = User::create(['name' => 'g', 'username' => 'g', 'password' => Hash::make('x'),
            'role' => 'guru', 'is_active' => true, 'must_change_password' => false]);
        $this->pas = Patient::create(['nama' => 'Uji', 'jenis_kelamin' => 'L',
            'tanggal_lahir' => now()->subYears(2)->subMonths(10)->toDateString(), 'created_by' => $this->guru->id]);

        $this->actingAs($this->guru);
        $items = Service::where('harga', '>', 0)->take(8)->get()
            ->map(fn ($s) => ['type' => 'service', 'id' => $s->id, 'qty' => 1])->all();
        $this->post('/staff/transactions', ['patient_id' => $this->pas->id, 'diskon' => 0, 'items' => $items]);
        $this->trx = Transaction::latest('id')->first();

        $this->rec = MedicalRecord::create([
            'patient_id' => $this->pas->id, 'user_id' => $this->guru->id, 'tanggal_periksa' => now()->toDateString(),
            'gula_darah' => 120, 'kolesterol' => 180, 'asam_urat' => 5, 'tensi_sistolik' => 120, 'tensi_diastolik' => 80,
            'suhu' => 36, 'nadi' => 80, 'respirasi' => 20, 'berat_badan' => 100, 'tinggi_badan' => 170, 'bmi' => 34.60,
            'catatan_gizi' => 'bagus gizinya', 'catatan' => 'pertahankan',
        ]);
        $this->trx->update(['medical_record_id' => $this->rec->id]);
    }

    public function test_nota_menampilkan_harga_bukan_gratis_untuk_item_berbayar(): void
    {
        $html = view('pdf.nota', [
            'transaction' => $this->trx->load(['patient', 'user', 'items', 'medicalRecord']),
            'qrCode' => base64_encode('x'), 'qrUrl' => 'http://x',
        ])->render();

        foreach ($this->trx->items as $item) {
            $this->assertStringContainsString(number_format($item->harga_satuan, 0, ',', '.'), $html);
        }
        $this->assertStringNotContainsString('>Gratis<', preg_replace('/\s+/', '', $html));
    }

    public function test_nota_pdf_satu_halaman(): void
    {
        $r = $this->get(route('staff.transactions.nota', $this->trx));
        $r->assertOk();
        $pdf = $r->getContent();
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page[^s]/', $pdf));
    }

    public function test_detail_pasien_judul_kolom_dan_isi_lengkap(): void
    {
        $r = $this->get(route('staff.patients.show', $this->pas));
        $r->assertOk();
        $r->assertSeeInOrder(['TENSI', 'SUHU / NADI / RESP', 'BMI', 'DATA TAMBAHAN', 'CATATAN']);
        $r->assertSee('34.6', false);
        $r->assertSee('36°C', false);
        $r->assertSee('bagus gizinya');
        $r->assertSee('pertahankan');
        $r->assertSee('(2 tahun)', false);
    }

    public function test_dashboard_pasien_memuat_bmi_catatan_dan_status_asam_urat(): void
    {
        $r = $this->withSession(['patient_id' => $this->pas->id])->get('/portal/dashboard');
        $r->assertOk();
        $r->assertSee('34.60', false);
        $r->assertSee('Obesitas');
        $r->assertSee('bagus gizinya');
        $r->assertSee('pertahankan');
        $r->assertDontSee('Lihat detail');
        $r->assertSee('Normal');
    }
}
