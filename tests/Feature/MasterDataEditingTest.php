<?php

namespace Tests\Feature;

use App\Models\Pekerja;
use App\Models\ProfilPekerja;
use App\Models\ReferensiBlokKebun;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MasterDataEditingTest extends TestCase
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
    }

    public function test_block_name_and_location_can_be_updated(): void
    {
        $block = ReferensiBlokKebun::create(['nama' => 'Blok Lama', 'lokasi' => 'Utara']);

        $response = $this->put(route('blok.update', $block), [
            'nama' => 'Blok Baru',
            'lokasi' => 'Selatan',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('blok_kebun', [
            'id' => $block->id,
            'nama' => 'Blok Baru',
            'lokasi' => 'Selatan',
        ]);
    }

    public function test_block_update_rejects_an_empty_name(): void
    {
        $block = ReferensiBlokKebun::create(['nama' => 'Blok Tetap', 'lokasi' => 'Utara']);

        $response = $this->put(route('blok.update', $block), [
            'nama' => '',
            'lokasi' => 'Selatan',
        ]);

        $response->assertInvalid(['nama']);
        $this->assertDatabaseHas('blok_kebun', [
            'id' => $block->id,
            'nama' => 'Blok Tetap',
            'lokasi' => 'Utara',
        ]);
    }

    public function test_worker_data_can_be_updated_and_tariff_change_is_recorded(): void
    {
        $worker = Pekerja::create(['nama' => 'Pekerja Lama']);
        ProfilPekerja::create([
            'pekerja_id' => $worker->id,
            'jenis_kelamin' => 'Laki-laki',
            'tarif_harian' => 125000,
            'catatan' => 'Catatan lama',
        ]);

        $response = $this->put(route('pekerja.update', $worker), [
            'nama' => 'Pekerja Baru',
            'jenis_kelamin' => 'Perempuan',
            'tarif_harian' => 150000,
            'alasan' => 'Penyesuaian tarif',
            'catatan' => 'Catatan baru',
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('pekerja', [
            'id' => $worker->id,
            'nama' => 'Pekerja Baru',
        ]);
        $this->assertDatabaseHas('workforce_profil_pekerja', [
            'pekerja_id' => $worker->id,
            'jenis_kelamin' => 'Perempuan',
            'tarif_harian' => 150000,
            'catatan' => 'Catatan baru',
        ]);
        $this->assertDatabaseHas('workforce_riwayat_tarif', [
            'pekerja_id' => $worker->id,
            'tarif_lama' => 125000,
            'tarif_baru' => 150000,
            'alasan' => 'Penyesuaian tarif',
        ]);
    }

    public function test_worker_update_rejects_an_empty_name_without_changing_the_worker(): void
    {
        $worker = Pekerja::create(['nama' => 'Pekerja Tetap']);
        ProfilPekerja::create([
            'pekerja_id' => $worker->id,
            'tarif_harian' => 125000,
        ]);

        $response = $this->put(route('pekerja.update', $worker), [
            'nama' => '',
            'tarif_harian' => 150000,
        ]);

        $response->assertInvalid(['nama']);
        $this->assertDatabaseHas('pekerja', [
            'id' => $worker->id,
            'nama' => 'Pekerja Tetap',
        ]);
        $this->assertDatabaseHas('workforce_profil_pekerja', [
            'pekerja_id' => $worker->id,
            'tarif_harian' => 125000,
        ]);
        $this->assertDatabaseCount('workforce_riwayat_tarif', 0);
    }
}
