<?php

namespace Tests\Feature;

use App\Models\Pekerja;
use App\Models\ProfilPekerja;
use App\Models\JenisPekerjaan;
use App\Services\PembayaranUpahService;
use App\Services\WageCalculationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WageManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createWorker(string $name, float $tarif): Pekerja
    {
        $worker = Pekerja::create(['nama' => $name]);
        ProfilPekerja::create(['pekerja_id' => $worker->id, 'tarif_harian' => $tarif]);
        return $worker;
    }

    protected function setUp(): void
    {
        parent::setUp();
        if (!Schema::hasTable('pekerja')) {
            Schema::create('pekerja', function (Blueprint $table) {
                $table->id();
                $table->string('nama');
                $table->timestamps();
            });
        }
        if (!Schema::hasTable('blok_kebun')) {
            Schema::create('blok_kebun', function (Blueprint $table) {
                $table->id();
                $table->string('nama');
                $table->string('lokasi')->nullable();
                $table->timestamps();
            });
        }
    }

    public function test_full_day_wage_uses_individual_tariff(): void
    {
        $worker = $this->createWorker('Pekerja Penuh', 150000);
        $wage = app(WageCalculationService::class)->ensureDailyWage($worker, '2026-12-27', 1);
        $this->assertEquals(150000, (float) $wage->total_upah);
    }

    public function test_half_day_wage_is_seventy_five_percent_case(): void
    {
        $worker = $this->createWorker('Pekerja Setengah', 150000);
        $wage = app(WageCalculationService::class)->ensureDailyWage($worker, '2026-12-27', 0.5);
        $this->assertEquals(75000, (float) $wage->total_upah);
    }

    public function test_special_tariff_and_one_wage_per_worker_per_day(): void
    {
        $worker = $this->createWorker('Pekerja Khusus', 170000);
        $service = app(WageCalculationService::class);
        $first = $service->ensureDailyWage($worker, '2026-12-27', 1);
        $second = $service->ensureDailyWage($worker, '2026-12-27', 1);
        $this->assertEquals($first->id, $second->id);
        $this->assertEquals(170000, (float) $second->total_upah);
        $this->assertDatabaseCount('workforce_upah_harian', 1);
    }

    public function test_tariff_change_preserves_historical_snapshot(): void
    {
        $worker = $this->createWorker('Pekerja Histori', 150000);
        $wage = app(WageCalculationService::class)->ensureDailyWage($worker, '2026-12-27', 1);
        $worker->profil->update(['tarif_harian' => 180000]);
        $this->assertEquals(150000, (float) $wage->fresh()->tarif_harian);
    }

    public function test_cash_payment_and_duplicate_payment_are_protected(): void
    {
        $worker = $this->createWorker('Pekerja Bayar', 100000);
        $wage = app(WageCalculationService::class)->ensureDailyWage($worker, '2026-12-27', 1);
        $service = app(PembayaranUpahService::class);
        $payment = $service->pay([$wage->id], '2026-12-27');
        $this->assertEquals(100000, (float) $payment->total_nominal);
        $this->assertEquals('sudah_dibayar', $wage->fresh()->status_pembayaran);

        $this->expectException(\RuntimeException::class);
        $service->pay([$wage->id], '2026-12-27');
    }

    public function test_dashboard_and_public_routes_do_not_require_authentication(): void
    {
        $this->get('/dashboard')->assertOk();
        $this->get('/pekerja')->assertOk();
        $this->get('/pekerjaan')->assertOk();
        $this->get('/upah-harian')->assertOk();
        $this->get('/pembayaran')->assertOk();
        $this->get('/laporan')->assertOk();
    }

    public function test_job_type_can_be_created_and_updated_without_legacy_table_errors(): void
    {
        $this->post('/jenis-pekerjaan', [
            'nama' => 'Panen',
            'deskripsi' => 'Pekerjaan panen',
            'satuan' => 'Tandan',
            'aktif' => true,
        ])->assertSessionHasNoErrors();

        $jobType = JenisPekerjaan::where('nama', 'Panen')->firstOrFail();

        $this->patch("/jenis-pekerjaan/{$jobType->id}", [
            'nama' => 'Panen Sawit',
            'deskripsi' => 'Pekerjaan panen',
            'satuan' => 'Tandan',
            'aktif' => true,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('workforce_jenis_pekerjaan', [
            'id' => $jobType->id,
            'nama' => 'Panen Sawit',
        ]);
    }
}
