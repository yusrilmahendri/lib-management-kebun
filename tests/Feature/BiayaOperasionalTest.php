<?php

namespace Tests\Feature;

use App\Models\BiayaOperasional;
use App\Models\JenisPekerjaan;
use App\Models\KategoriBiaya;
use App\Models\Pekerja;
use App\Models\Pekerjaan;
use App\Models\ProfilPekerja;
use App\Models\ReferensiBlokKebun;
use App\Models\UpahHarian;
use App\Services\DashboardService;
use App\Services\ReportService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BiayaOperasionalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('pekerja')) {
            Schema::create('pekerja', function (Blueprint $table): void {
                $table->id();
                $table->string('nama');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('blok_kebun')) {
            Schema::create('blok_kebun', function (Blueprint $table): void {
                $table->id();
                $table->string('nama');
                $table->string('lokasi')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('biaya_operasional')) {
            Schema::create('biaya_operasional', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('periode_panen_id');
                $table->string('kategori');
                $table->decimal('jumlah', 15, 2);
                $table->date('tanggal');
                $table->unsignedBigInteger('blok_kebun_id');
                $table->timestamps();
            });
        }
    }

    public function test_standalone_batch_expenses_are_saved_once_with_manual_and_calculated_amounts(): void
    {
        $category = $this->activeCategory();

        $response = $this->post('/biaya-operasional', [
            'items' => [
                ['kategori_biaya_id' => $category->id, 'tanggal' => '2027-01-01', 'nama' => 'Bensin mobil', 'jumlah' => 100000],
                ['kategori_biaya_id' => $category->id, 'tanggal' => '2027-01-01', 'nama' => 'Kue pekerja', 'jumlah' => 75000],
                ['kategori_biaya_id' => $category->id, 'tanggal' => '2027-01-01', 'nama' => 'Air mineral', 'kuantitas' => 2.5, 'harga_satuan' => 10000],
            ],
        ]);

        $response->assertRedirect(route('biaya-operasional.index'));
        $this->assertDatabaseCount('workforce_biaya_operasional', 3);
        $this->assertDatabaseCount('workforce_biaya_operasional_blok', 0);
        $this->assertDatabaseCount('workforce_biaya_operasional_pekerjaan', 0);
        $this->assertDatabaseCount('biaya_operasional', 0);

        $calculated = BiayaOperasional::where('nama', 'Air mineral')->firstOrFail();
        $this->assertSame('25000.00', $calculated->jumlah);
        $this->assertSame('tunai', $calculated->metode_pembayaran);
        $this->assertSame('sudah_dibayar', $calculated->status_pembayaran);
        $this->assertSame(200000.0, (float) BiayaOperasional::sum('jumlah'));
    }

    public function test_one_cost_linked_to_multiple_blocks_and_jobs_is_counted_once(): void
    {
        $category = $this->activeCategory();
        $blocks = [
            ReferensiBlokKebun::create(['nama' => 'Blok A']),
            ReferensiBlokKebun::create(['nama' => 'Blok B']),
        ];
        $type = JenisPekerjaan::query()->firstOrFail();
        $jobs = [
            $this->createJob($type, '2027-01-01', [$blocks[0]]),
            $this->createJob($type, '2027-01-01', [$blocks[1]]),
        ];

        $response = $this->post('/biaya-operasional', [
            'items' => [[
                'kategori_biaya_id' => $category->id,
                'tanggal' => '2027-01-01',
                'nama' => 'Bahan dipakai bersama',
                'jumlah' => 300000,
                'blok_ids' => [$blocks[0]->id, $blocks[1]->id],
                'pekerjaan_ids' => [$jobs[0]->id, $jobs[1]->id],
            ]],
        ]);

        $response->assertRedirect(route('biaya-operasional.index'));
        $this->assertDatabaseCount('workforce_biaya_operasional', 1);
        $this->assertDatabaseCount('workforce_biaya_operasional_blok', 2);
        $this->assertDatabaseCount('workforce_biaya_operasional_pekerjaan', 2);

        $dashboard = app(DashboardService::class)([
            'start' => '2027-01-01',
            'end' => '2027-01-01',
            'blok_id' => $blocks[0]->id,
            'jenis_id' => $type->id,
        ]);
        $this->assertSame(300000.0, $dashboard['total_biaya_operasional']);
        $this->assertSame(300000.0, $dashboard['total_biaya_pekerjaan_kebun']);

        $report = app(ReportService::class)->biayaOperasional('2027-01-01', '2027-01-01');
        $this->assertSame(300000.0, $report['total']);
        $this->assertSame(300000.0, $report['blok']->firstWhere('label', 'Beberapa blok / belum dialokasikan')['jumlah']);
        $this->assertSame(300000.0, $report['jenis_pekerjaan']->firstWhere('label', 'Beberapa pekerjaan / belum dialokasikan')['jumlah']);
    }

    public function test_job_creation_saves_wages_and_operational_costs_in_one_transaction(): void
    {
        $worker = $this->createWorker('Pekerja Kebun', 125000);
        $block = ReferensiBlokKebun::create(['nama' => 'Blok C']);
        $type = JenisPekerjaan::query()->firstOrFail();
        $category = $this->activeCategory();

        $response = $this->post('/pekerjaan', [
            'tanggal' => '2027-01-01',
            'jenis_pekerjaan_id' => $type->id,
            'status' => 'selesai',
            'blok_ids' => [$block->id],
            'pekerja_ids' => [$worker->id],
            'biaya_operasional' => [[
                'kategori_biaya_id' => $category->id,
                'tanggal' => '2027-01-01',
                'nama' => 'Air minum pekerja',
                'jumlah' => 25000,
                'blok_ids' => [$block->id],
            ]],
        ]);

        $response->assertRedirect(route('pekerjaan.index'));
        $job = Pekerjaan::query()->firstOrFail();
        $cost = BiayaOperasional::query()->firstOrFail();
        $this->assertSame(1, $job->biayaOperasional()->count());
        $this->assertSame(1, $cost->bloks()->count());
        $this->assertSame('125000.00', UpahHarian::query()->firstOrFail()->total_upah);
    }

    public function test_actual_cash_includes_paid_wages_and_paid_costs_only(): void
    {
        $worker = $this->createWorker('Pekerja Dibayar', 100000);
        UpahHarian::create([
            'pekerja_id' => $worker->id,
            'nama_pekerja_snapshot' => $worker->nama,
            'tanggal' => '2027-01-01',
            'tarif_harian' => 100000,
            'bobot_kehadiran' => 1,
            'total_upah' => 100000,
            'kehadiran' => 'penuh',
            'status_pembayaran' => 'dibayar_sebagian',
            'jumlah_dibayar' => 35000,
        ]);
        $category = $this->activeCategory();
        $this->storeCosts($category, [
            ['tanggal' => '2027-01-01', 'nama' => 'Konsumsi dibayar', 'jumlah' => 50000],
            ['tanggal' => '2027-01-01', 'nama' => 'Peralatan belum dibayar', 'jumlah' => 20000, 'status_pembayaran' => 'belum_dibayar'],
        ]);

        $dashboard = app(DashboardService::class)([
            'start' => '2027-01-01',
            'end' => '2027-01-01',
        ]);

        $this->assertSame(100000.0, $dashboard['total_upah_harian']);
        $this->assertSame(70000.0, $dashboard['total_biaya_operasional']);
        $this->assertSame(170000.0, $dashboard['total_biaya_pekerjaan_kebun']);
        $this->assertSame(35000.0, $dashboard['total_upah_dibayar']);
        $this->assertSame(65000.0, $dashboard['total_upah_belum_dibayar']);
        $this->assertSame(85000.0, $dashboard['total_pengeluaran_kas']);
    }

    public function test_dashboard_filters_keep_general_costs_separate_from_worker_allocation(): void
    {
        $worker = $this->createWorker('Pekerja Terfilter', 90000);
        $block = ReferensiBlokKebun::create(['nama' => 'Blok Terfilter']);
        $job = $this->createJob(JenisPekerjaan::query()->firstOrFail(), '2027-01-01', [$block]);
        $job->penugasans()->create([
            'pekerja_id' => $worker->id,
            'nama_pekerja_snapshot' => $worker->nama,
        ]);
        $category = $this->activeCategory();
        $this->storeCosts($category, [
            ['tanggal' => '2027-01-01', 'nama' => 'Biaya pekerjaan', 'jumlah' => 20000, 'pekerjaan_ids' => [$job->id]],
            ['tanggal' => '2027-01-01', 'nama' => 'Biaya umum', 'jumlah' => 5000],
        ]);

        $dashboard = app(DashboardService::class)([
            'start' => '2027-01-01',
            'end' => '2027-01-01',
            'pekerja_id' => $worker->id,
        ]);

        $this->assertSame(20000.0, $dashboard['total_biaya_operasional']);
        $this->assertSame(5000.0, $dashboard['total_biaya_operasional_belum_dialokasikan']);
        $this->assertSame(5000.0, $dashboard['pengeluaran_kas_belum_dialokasikan']);
    }

    public function test_cost_updates_and_cancellations_are_recorded_without_removing_history(): void
    {
        $category = $this->activeCategory();
        $this->storeCosts($category, [
            ['tanggal' => '2027-01-01', 'nama' => 'Biaya awal', 'jumlah' => 10000],
        ]);
        $cost = BiayaOperasional::query()->firstOrFail();

        $this->put("/biaya-operasional/{$cost->id}", [
            'kategori_biaya_id' => $category->id,
            'tanggal' => '2027-01-01',
            'nama' => 'Biaya diperbarui',
            'jumlah' => 15000,
            'metode_pembayaran' => 'transfer',
            'status_pembayaran' => 'belum_dibayar',
            'blok_ids' => [],
            'pekerjaan_ids' => [],
        ])->assertRedirect(route('biaya-operasional.show', $cost));

        $this->assertSame('15000.00', $cost->fresh()->jumlah);
        $this->delete("/biaya-operasional/{$cost->id}")
            ->assertRedirect(route('biaya-operasional.index'));

        $this->assertSoftDeleted('workforce_biaya_operasional', ['id' => $cost->id]);
        $this->assertDatabaseCount('workforce_activity_logs', 3);
    }

    public function test_category_management_preserves_categories_used_by_transactions(): void
    {
        $response = $this->post('/biaya-operasional/kategori', ['nama' => 'Transportasi lapangan']);
        $response->assertRedirect();
        $category = KategoriBiaya::where('nama', 'Transportasi lapangan')->firstOrFail();

        $this->delete("/biaya-operasional/kategori/{$category->id}")->assertRedirect();

        $this->assertSame('nonaktif', $category->fresh()->status);
        $this->assertModelExists($category);
    }

    public function test_filtered_costs_are_available_in_the_list_export_and_print_view(): void
    {
        $category = $this->activeCategory();
        $this->storeCosts($category, [
            ['tanggal' => '2027-01-01', 'nama' => 'Biaya yang dicari', 'jumlah' => 10000],
            ['tanggal' => '2027-01-01', 'nama' => 'Biaya lain', 'jumlah' => 5000],
        ]);

        $this->get('/biaya-operasional?q=dicari')
            ->assertOk();

        $csv = $this->get('/biaya-operasional/export?q=dicari')
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('Biaya yang dicari', $csv);
        $this->assertStringNotContainsString('Biaya lain', $csv);
        $this->get('/biaya-operasional/cetak?q=dicari')
            ->assertOk()
            ->assertSee('Biaya yang dicari')
            ->assertDontSee('Biaya lain');
    }

    public function test_cost_index_exposes_paginator_total_at_the_root_level(): void
    {
        $this->get('/biaya-operasional')
            ->assertInertia(fn (Assert $page) => $page
                ->component('BiayaOperasional/Index')
                ->has('biaya', fn (Assert $page) => $page
                    ->where('total', 0)
                    ->has('data')
                    ->missing('meta')
                    ->etc()
                )
            );
    }

    public function test_receipt_image_is_stored_with_the_operational_cost(): void
    {
        Storage::fake('public');
        $category = $this->activeCategory();

        $this->post('/biaya-operasional', [
            'items' => [[
                'kategori_biaya_id' => $category->id,
                'tanggal' => '2027-01-01',
                'nama' => 'Pengeluaran dengan nota',
                'jumlah' => 10000,
                'bukti_pembayaran' => UploadedFile::fake()->image('nota.jpg'),
            ]],
        ])->assertRedirect(route('biaya-operasional.index'));

        $cost = BiayaOperasional::query()->firstOrFail();
        Storage::disk('public')->assertExists($cost->bukti_pembayaran);
    }

    public function test_export_neutralizes_formula_like_category_names(): void
    {
        $category = KategoriBiaya::create([
            'nama' => '=SUM(A1:A2)',
            'status' => 'aktif',
        ]);
        $this->storeCosts($category, [
            ['tanggal' => '2027-01-01', 'nama' => 'Pengeluaran kategori khusus', 'jumlah' => 10000],
        ]);

        $csv = $this->get('/biaya-operasional/export')
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString("'=SUM(A1:A2)", $csv);
    }

    public function test_operational_cost_changes_do_not_write_to_the_harvest_cost_table(): void
    {
        $this->storeCosts($this->activeCategory(), [
            ['tanggal' => '2027-01-01', 'nama' => 'Pengeluaran workforce', 'jumlah' => 1000],
        ]);

        $this->assertSame(
            ['id', 'periode_panen_id', 'kategori', 'jumlah', 'tanggal', 'blok_kebun_id', 'created_at', 'updated_at'],
            Schema::getColumnListing('biaya_operasional'),
        );
        $this->assertDatabaseCount('biaya_operasional', 0);
        $this->assertDatabaseCount('workforce_biaya_operasional', 1);
    }

    private function activeCategory(): KategoriBiaya
    {
        return KategoriBiaya::query()->where('status', 'aktif')->firstOrFail();
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    private function storeCosts(KategoriBiaya $category, array $items): void
    {
        $this->post('/biaya-operasional', [
            'items' => array_map(
                fn (array $item): array => ['kategori_biaya_id' => $category->id, ...$item],
                $items,
            ),
        ])->assertRedirect(route('biaya-operasional.index'));
    }

    private function createWorker(string $name, float $tariff): Pekerja
    {
        $worker = Pekerja::create(['nama' => $name]);
        ProfilPekerja::create(['pekerja_id' => $worker->id, 'tarif_harian' => $tariff]);

        return $worker;
    }

    /**
     * @param  array<int, ReferensiBlokKebun>  $blocks
     */
    private function createJob(JenisPekerjaan $type, string $date, array $blocks): Pekerjaan
    {
        $job = Pekerjaan::create([
            'jenis_pekerjaan_id' => $type->id,
            'tanggal' => $date,
            'status' => 'selesai',
        ]);

        foreach ($blocks as $block) {
            $job->bloks()->create([
                'blok_kebun_id' => $block->id,
                'nama_blok_snapshot' => $block->nama,
            ]);
        }

        return $job;
    }
}
