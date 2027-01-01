<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('workforce_kategori_biaya')) {
            Schema::create('workforce_kategori_biaya', function (Blueprint $table) {
                $table->id();
                $table->string('nama')->unique();
                $table->text('deskripsi')->nullable();
                $table->string('status')->default('aktif');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('workforce_biaya_operasional')) {
            Schema::create('workforce_biaya_operasional', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kategori_biaya_id')
                    ->constrained('workforce_kategori_biaya')
                    ->restrictOnDelete();
                $table->date('tanggal');
                $table->string('nama');
                $table->decimal('kuantitas', 15, 3)->nullable();
                $table->string('satuan')->nullable();
                $table->decimal('harga_satuan', 15, 2)->nullable();
                $table->decimal('jumlah', 15, 2);
                $table->string('metode_pembayaran')->default('tunai');
                $table->string('status_pembayaran')->default('sudah_dibayar');
                $table->string('bukti_pembayaran')->nullable();
                $table->text('catatan')->nullable();
                $table->timestamps();
                $table->softDeletes();
                $table->index(['tanggal', 'kategori_biaya_id']);
                $table->index(['tanggal', 'status_pembayaran']);
            });
        }

        if (! Schema::hasTable('workforce_biaya_operasional_blok')) {
            Schema::create('workforce_biaya_operasional_blok', function (Blueprint $table) {
                $table->id();
                $table->foreignId('biaya_operasional_id')
                    ->constrained('workforce_biaya_operasional')
                    ->cascadeOnDelete();
                $table->unsignedBigInteger('blok_kebun_id');
                $table->timestamps();
                $table->unique(
                    ['biaya_operasional_id', 'blok_kebun_id'],
                    'workforce_biaya_operasional_blok_unique'
                );
                $table->index('blok_kebun_id');
            });
        }

        if (! Schema::hasTable('workforce_biaya_operasional_pekerjaan')) {
            Schema::create('workforce_biaya_operasional_pekerjaan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('biaya_operasional_id')
                    ->constrained(
                        'workforce_biaya_operasional',
                        indexName: 'workforce_bio_job_cost_fk',
                    )
                    ->cascadeOnDelete();
                $table->foreignId('pekerjaan_id')
                    ->constrained(
                        'workforce_pekerjaan',
                        indexName: 'workforce_bio_job_job_fk',
                    )
                    ->cascadeOnDelete();
                $table->timestamps();
                $table->unique(
                    ['biaya_operasional_id', 'pekerjaan_id'],
                    'workforce_biaya_operasional_pekerjaan_unique'
                );
                $table->index('pekerjaan_id');
            });
        }

        $this->ensureOperationalCostJobConstraints();
        $now = now();
        DB::table('workforce_kategori_biaya')->insertOrIgnore(array_map(
            fn (string $nama): array => [
                'nama' => $nama,
                'deskripsi' => null,
                'status' => 'aktif',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'Konsumsi',
                'Kue dan makanan ringan',
                'Air minum',
                'Bensin mobil',
                'Solar',
                'Bahan bakar peralatan',
                'Transportasi pekerja',
                'Peralatan kerja',
                'Material',
                'Perawatan peralatan',
                'Lainnya',
            ],
        ));
    }

    private function ensureOperationalCostJobConstraints(): void
    {
        $tableName = 'workforce_biaya_operasional_pekerjaan';

        if (! Schema::hasForeignKey($tableName, ['biaya_operasional_id'])) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreign('biaya_operasional_id', 'workforce_bio_job_cost_fk')
                    ->references('id')
                    ->on('workforce_biaya_operasional')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasForeignKey($tableName, ['pekerjaan_id'])) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->foreign('pekerjaan_id', 'workforce_bio_job_job_fk')
                    ->references('id')
                    ->on('workforce_pekerjaan')
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasIndex($tableName, ['biaya_operasional_id', 'pekerjaan_id'], 'unique')) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->unique(
                    ['biaya_operasional_id', 'pekerjaan_id'],
                    'workforce_biaya_operasional_pekerjaan_unique'
                );
            });
        }

        if (! Schema::hasIndex($tableName, ['pekerjaan_id'])) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->index('pekerjaan_id');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('workforce_biaya_operasional_pekerjaan');
        Schema::dropIfExists('workforce_biaya_operasional_blok');
        Schema::dropIfExists('workforce_biaya_operasional');
        Schema::dropIfExists('workforce_kategori_biaya');
    }
};
