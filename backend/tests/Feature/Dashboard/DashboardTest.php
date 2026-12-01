<?php

namespace Tests\Feature\Dashboard;

use App\Models\AcademicYear;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\ReportCard;
use App\Models\Semester;
use App\Models\StudentEnrollment;
use App\Models\Unit;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CashFixtures;
use Tests\Concerns\FinanceFixtures;
use Tests\Concerns\FinanceReportFixtures;
use Tests\Concerns\InvoiceFixtures;
use Tests\Concerns\PaymentFixtures;
use Tests\Concerns\ReportFixtures;
use Tests\Concerns\SchoolFixtures;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use CashFixtures, FinanceFixtures, FinanceReportFixtures, InvoiceFixtures, PaymentFixtures, RefreshDatabase, ReportFixtures, SchoolFixtures;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpInvoiceContext();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function dashboard(?User $as = null)
    {
        return $this->actingAs($as ?? $this->tu)->getJson('/api/v1/dashboard');
    }

    private function unitRow(array $json, string $code): array
    {
        return collect($json['data']['overview']['units'])->firstWhere('code', $code);
    }

    public function test_belum_login_ditolak(): void
    {
        $this->getJson('/api/v1/dashboard')->assertStatus(401);
    }

    public function test_tu_dan_superadmin_mendapat_overview_tanpa_homerooms(): void
    {
        foreach ([$this->tu, $this->superadmin] as $user) {
            $this->dashboard($user)->assertOk()
                ->assertJsonPath('data.academic.year.name', $this->year->name)
                ->assertJsonStructure(['data' => ['academic', 'overview' => ['units', 'assets_general', 'report_cards', 'finance'], 'generated_at']])
                ->assertJsonMissingPath('data.homerooms');
        }
    }

    public function test_hitungan_siswa_rombel_staf_dan_aset_per_unit(): void
    {
        $this->sdStudent('Andi');
        $this->sdStudent('Budi');
        $this->smpStudent('Citra');
        $keluar = $this->sdStudent('Dedi');
        $keluar->update(['status' => 'inactive']);

        $sdId = Unit::where('code', 'SD')->value('id');
        $guruSd = $this->teacher('Bu Sari');
        $guruSd->unitAssignments()->create(['unit_id' => $sdId, 'role_title' => 'Guru']);
        $guruNonaktif = $this->teacher('Pak Lama', ['is_active' => false]);
        $guruNonaktif->unitAssignments()->create(['unit_id' => $sdId, 'role_title' => 'Guru']);
        $guruSelesai = $this->teacher('Bu Purna');
        $guruSelesai->unitAssignments()->create(['unit_id' => $sdId, 'role_title' => 'Guru', 'end_date' => '2020-01-01']);

        $kategori = AssetCategory::firstOrFail();
        $buat = fn (string $kode, ?int $unitId, string $status) => Asset::create([
            'code' => $kode, 'name' => 'Aset '.$kode, 'asset_category_id' => $kategori->id, 'unit_id' => $unitId,
            'quantity' => 1, 'item_condition' => 'good', 'status' => $status,
        ]);
        $buat('T-1', $sdId, 'active');
        $buat('T-2', $sdId, 'disposed');
        $buat('T-3', null, 'active');

        $json = $this->dashboard()->assertOk()->json();

        $sd = $this->unitRow($json, 'SD');
        $this->assertSame(2, $sd['students']);   // Dedi nonaktif tidak dihitung
        $this->assertSame(1, $sd['classrooms']);
        $this->assertSame(1, $sd['staff']);      // nonaktif dan yang penugasannya sudah selesai tidak dihitung
        $this->assertSame(1, $sd['assets']);     // aset yang dihapus (disposed) tidak dihitung

        $this->assertSame(1, $this->unitRow($json, 'SMP')['students']);
        $this->assertSame(0, $this->unitRow($json, 'TK')['students']);
        $this->assertSame(1, $json['data']['overview']['assets_general']);
    }

    public function test_keuangan_bulan_ini_sama_dengan_laporan(): void
    {
        $this->sppRate(300000);
        $andi = $this->sdStudent('Andi');
        $invoice = $this->sppInvoice($andi, '2026-10');   // jatuh tempo 10 Okt
        $this->payOn($invoice, 100000, '2026-10-15');
        $this->cashIn(50000, '2026-10-16', 'SD');
        $this->cashOut(20000, '2026-10-18');
        $this->payOn($this->sppInvoice($andi, '2026-11'), 300000, '2026-10-20');   // dibayar "hari ini" di bawah

        Carbon::setTestNow(Carbon::parse('2026-10-20 10:00:00', 'Asia/Jakarta'));

        $finance = $this->dashboard()->assertOk()->json('data.overview.finance');
        $laporan = $this->report('summary', ['date_from' => '2026-10-01', 'date_to' => '2026-10-20'])->assertOk()->json('data.total');
        $tunggakan = $this->report('arrears', ['as_of' => '2026-10-20'])->assertOk()->json('data.total');

        $this->assertSame('2026-10-01', $finance['period']['from']);
        $this->assertSame('2026-10-20', $finance['period']['to']);
        $this->assertSame(400000, $finance['student_payments']);
        $this->assertSame(50000, $finance['other_income']);
        $this->assertSame(20000, $finance['expense']);
        $this->assertSame($laporan['balance'], $finance['balance']);
        $this->assertSame(430000, $finance['balance']);
        $this->assertSame($tunggakan['outstanding'], $finance['arrears']['outstanding']);
        $this->assertSame(200000, $finance['arrears']['outstanding']);
        $this->assertSame(1, $finance['today']['count']);
        $this->assertSame(300000, $finance['today']['total']);
    }

    public function test_progres_rapor_per_unit_untuk_semester_aktif(): void
    {
        $template = $this->makeTemplate('SD');
        $a = $this->sdStudent('Andi');
        $b = $this->sdStudent('Budi');
        $this->sdStudent('Cici');

        $buat = function ($siswa, string $status) use ($template) {
            $enrollment = StudentEnrollment::where('student_id', $siswa->id)->firstOrFail();

            return ReportCard::create([
                'student_id' => $siswa->id, 'enrollment_id' => $enrollment->id,
                'semester_id' => Semester::where('is_active', true)->value('id'),
                'template_id' => $template->id, 'status' => $status, 'data' => [],
                'filled_by' => $this->tu->id,
                'finalized_by' => $status === 'final' ? $this->tu->id : null,
                'finalized_at' => $status === 'final' ? now() : null,
            ]);
        };
        $buat($a, 'draft');
        $buat($b, 'final');

        $kartu = collect($this->dashboard()->assertOk()->json('data.overview.report_cards'));
        $row = $kartu->firstWhere('unit', 'SD');

        $this->assertSame(3, $row['students']);
        $this->assertSame(1, $row['draft']);
        $this->assertSame(1, $row['final']);
        $this->assertSame(1, $row['not_started']);
        $this->assertNull($kartu->firstWhere('unit', 'TK'));   // TK tanpa rapor
    }

    public function test_guru_wali_kelas_hanya_mendapat_homerooms(): void
    {
        $wali = $this->teacher('Bu Wali');
        $kelas = $this->makeClassroom('SD', '1', '1A', null, $wali);
        $this->makeStudent(['name' => 'Andi'], $kelas);
        $this->makeStudent(['name' => 'Budi'], $kelas);
        $user = $this->actAs('guru', ['staff_id' => $wali->id]);

        $this->dashboard($user)->assertOk()
            ->assertJsonMissingPath('data.overview')
            ->assertJsonCount(1, 'data.homerooms')
            ->assertJsonPath('data.homerooms.0.name', '1A')
            ->assertJsonPath('data.homerooms.0.unit', 'SD')
            ->assertJsonPath('data.homerooms.0.students', 2)
            ->assertJsonPath('data.homerooms.0.draft', 0)
            ->assertJsonPath('data.homerooms.0.not_started', 2);
    }

    public function test_guru_tanpa_rombel_mendapat_daftar_kosong(): void
    {
        $guru = $this->teacher('Bu Biasa');
        $user = $this->actAs('guru', ['staff_id' => $guru->id]);

        $this->dashboard($user)->assertOk()
            ->assertJsonMissingPath('data.overview')
            ->assertJsonCount(0, 'data.homerooms');
    }

    public function test_guru_tanpa_staf_tidak_mendapat_bagian_apa_pun(): void
    {
        $this->dashboard($this->guru)->assertOk()
            ->assertJsonMissingPath('data.overview')
            ->assertJsonMissingPath('data.homerooms')
            ->assertJsonStructure(['data' => ['academic', 'generated_at']]);
    }

    public function test_tanpa_tahun_ajaran_aktif_tetap_berhasil(): void
    {
        AcademicYear::query()->update(['is_active' => false]);
        Semester::query()->update(['is_active' => false]);

        $this->dashboard()->assertOk()
            ->assertJsonPath('data.academic.year', null)
            ->assertJsonPath('data.overview.report_cards', null)
            ->assertJsonPath('data.overview.units.0.students', 0);
    }
}
