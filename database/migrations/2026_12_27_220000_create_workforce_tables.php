<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workforce_profil_pekerja', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pekerja_id')->unique();
            $table->string('jenis_kelamin')->nullable();
            $table->decimal('tarif_harian', 15, 2)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('workforce_riwayat_tarif', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pekerja_id');
            $table->decimal('tarif_lama', 15, 2)->nullable();
            $table->decimal('tarif_baru', 15, 2);
            $table->text('alasan')->nullable();
            $table->timestamps();
            $table->index('pekerja_id');
        });

        Schema::create('workforce_jenis_pekerjaan', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->unique();
            $table->text('deskripsi')->nullable();
            $table->string('satuan')->default('Tidak ada');
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('workforce_pekerjaan', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_pekerjaan_id')->constrained('workforce_jenis_pekerjaan')->restrictOnDelete();
            $table->date('tanggal');
            $table->text('deskripsi')->nullable();
            $table->text('catatan')->nullable();
            $table->enum('status', ['direncanakan','sedang_dikerjakan','selesai','dilanjutkan','dibatalkan'])->default('direncanakan');
            $table->string('foto')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tanggal', 'status']);
        });

        Schema::create('workforce_pekerjaan_blok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pekerjaan_id')->constrained('workforce_pekerjaan')->cascadeOnDelete();
            $table->unsignedBigInteger('blok_kebun_id');
            $table->string('nama_blok_snapshot')->nullable();
            $table->decimal('target', 15, 2)->nullable();
            $table->decimal('realisasi', 15, 2)->nullable();
            $table->string('satuan')->nullable();
            $table->decimal('waktu_kerja_jam', 8, 2)->nullable();
            $table->timestamps();
            $table->index(['blok_kebun_id', 'pekerjaan_id']);
        });

        Schema::create('workforce_penugasan_pekerja', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pekerjaan_id')->constrained('workforce_pekerjaan')->cascadeOnDelete();
            $table->unsignedBigInteger('pekerja_id');
            $table->string('nama_pekerja_snapshot')->nullable();
            $table->decimal('jam_kerja', 8, 2)->nullable();
            $table->timestamps();
            $table->unique(['pekerjaan_id', 'pekerja_id']);
            $table->index('pekerja_id');
        });

        Schema::create('workforce_penugasan_blok', function (Blueprint $table) {
            $table->id();
            $table->foreignId('penugasan_pekerja_id')->constrained('workforce_penugasan_pekerja')->cascadeOnDelete();
            $table->foreignId('pekerjaan_blok_id')->constrained('workforce_pekerjaan_blok')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['penugasan_pekerja_id', 'pekerjaan_blok_id'], 'uniq_penugasan_blok');
        });

        Schema::create('workforce_upah_harian', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pekerja_id');
            $table->string('nama_pekerja_snapshot')->nullable();
            $table->date('tanggal');
            $table->decimal('tarif_harian', 15, 2);
            $table->decimal('bobot_kehadiran', 3, 2)->default(1);
            $table->decimal('total_upah', 15, 2);
            $table->enum('kehadiran', ['penuh','setengah','tidak_hadir']);
            $table->text('alasan_penyesuaian')->nullable();
            $table->enum('status_pembayaran', ['belum_dibayar','dibayar_sebagian','sudah_dibayar'])->default('belum_dibayar');
            $table->decimal('jumlah_dibayar', 15, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['pekerja_id', 'tanggal']);
            $table->index(['tanggal', 'status_pembayaran']);
        });

        Schema::create('workforce_pembayaran', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal_pembayaran');
            $table->enum('metode', ['cash'])->default('cash');
            $table->decimal('total_nominal', 15, 2);
            $table->text('catatan')->nullable();
            $table->string('nomor_rekap')->unique();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('workforce_detail_pembayaran', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pembayaran_id')->constrained('workforce_pembayaran')->restrictOnDelete();
            $table->foreignId('upah_harian_id')->constrained('workforce_upah_harian')->restrictOnDelete();
            $table->decimal('nominal', 15, 2);
            $table->timestamps();
            $table->unique(['pembayaran_id', 'upah_harian_id']);
        });

        Schema::create('workforce_pengaturan', function (Blueprint $table) {
            $table->string('kunci')->primary();
            $table->text('nilai')->nullable();
            $table->timestamps();
        });

        Schema::create('workforce_activity_logs', function (Blueprint $table) {
            $table->id();
            $table->string('aksi');
            $table->string('entitas')->nullable();
            $table->unsignedBigInteger('entitas_id')->nullable();
            $table->json('detail')->nullable();
            $table->timestamps();
            $table->index(['entitas', 'entitas_id']);
        });

        DB::table('workforce_jenis_pekerjaan')->insert([
            ['nama'=>'Pemupukan','deskripsi'=>null,'satuan'=>'Karung','aktif'=>true,'created_at'=>now(),'updated_at'=>now()],
            ['nama'=>'Penyemprotan','deskripsi'=>null,'satuan'=>'Liter','aktif'=>true,'created_at'=>now(),'updated_at'=>now()],
            ['nama'=>'Penunasan pelepah','deskripsi'=>null,'satuan'=>'Pokok','aktif'=>true,'created_at'=>now(),'updated_at'=>now()],
            ['nama'=>'Pembersihan piringan','deskripsi'=>null,'satuan'=>'Hektare','aktif'=>true,'created_at'=>now(),'updated_at'=>now()],
        ]);
    }

    public function down(): void
    {
        foreach ([
            'workforce_activity_logs','workforce_pengaturan','workforce_detail_pembayaran','workforce_pembayaran',
            'workforce_upah_harian','workforce_penugasan_blok','workforce_penugasan_pekerja','workforce_pekerjaan_blok',
            'workforce_pekerjaan','workforce_jenis_pekerjaan','workforce_riwayat_tarif','workforce_profil_pekerja',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
