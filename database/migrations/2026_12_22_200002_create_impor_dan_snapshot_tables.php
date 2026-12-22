<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('konfigurasi_konektor', function (Blueprint $table) {
            $table->id();
            $table->string('domain', 50)->unique();
            $table->string('nama_tampilan');
            $table->string('unit_pemilik');
            $table->string('sumber_aktif', 30)->default('excel'); // api | excel | manual
            $table->string('endpoint_api')->nullable();
            $table->boolean('fallback_otomatis')->default(true);
            $table->timestamp('sinkron_terakhir')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('impor_batch', function (Blueprint $table) {
            $table->id();
            $table->string('domain', 50);
            $table->string('nama_file');
            $table->string('path_file');
            $table->string('status', 30)->default('menunggu_validasi'); // menunggu_validasi | siap_promosi | dipromosikan | gagal
            $table->unsignedInteger('total_baris')->default(0);
            $table->unsignedInteger('baris_valid')->default(0);
            $table->unsignedInteger('baris_error')->default(0);
            $table->foreignId('diunggah_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dipromosikan_pada')->nullable();
            $table->text('ringkasan_error')->nullable();
            $table->timestamps();
        });

        Schema::create('impor_baris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('impor_batch_id')->constrained('impor_batch')->cascadeOnDelete();
            $table->unsignedInteger('nomor_baris');
            $table->json('payload_json');
            $table->string('status', 20)->default('valid'); // valid | error | dipromosikan
            $table->text('pesan_error')->nullable();
            $table->timestamps();

            $table->index(['impor_batch_id', 'status']);
        });

        Schema::create('snapshot_data', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun_ts');
            $table->string('nama_snapshot');
            $table->string('status', 20)->default('aktif'); // aktif | beku
            $table->json('metrik_json');
            $table->text('catatan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dibekukan_pada')->nullable();
            $table->timestamps();

            $table->index(['prodi_id', 'tahun_ts', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('snapshot_data');
        Schema::dropIfExists('impor_baris');
        Schema::dropIfExists('impor_batch');
        Schema::dropIfExists('konfigurasi_konektor');
    }
};
