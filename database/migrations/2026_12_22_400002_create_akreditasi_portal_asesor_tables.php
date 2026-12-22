<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_akreditasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 40)->unique();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->cascadeOnDelete();
            $table->foreignId('lembaga_akreditasi_id')->constrained('lembaga_akreditasi')->restrictOnDelete();
            $table->foreignId('versi_instrumen_id')->constrained('versi_instrumen')->restrictOnDelete();
            $table->foreignId('snapshot_data_id')->nullable()->constrained('snapshot_data')->nullOnDelete();
            $table->foreignId('sesi_penilaian_id')->nullable()->constrained('sesi_penilaian')->nullOnDelete();
            $table->unsignedSmallInteger('tahun_ts');
            $table->string('tahap', 30)->default('persiapan');
            $table->date('target_submit')->nullable();
            $table->date('tanggal_al')->nullable();
            $table->json('draf_led_json')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('akses_asesor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_akreditasi_id')->constrained('pengajuan_akreditasi')->cascadeOnDelete();
            $table->string('nama_asesor');
            $table->string('instansi')->nullable();
            $table->string('email')->nullable();
            $table->string('token', 64)->unique();
            $table->string('kode_pin', 12);
            $table->timestamp('berlaku_mulai');
            $table->timestamp('berlaku_sampai');
            $table->timestamp('setuju_kerahasiaan_pada')->nullable();
            $table->boolean('izinkan_unduh')->default(false);
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::create('log_akses_asesor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('akses_asesor_id')->constrained('akses_asesor')->cascadeOnDelete();
            $table->string('aksi', 50); // buka_portal | setuju_nda | lihat_butir | buka_dokumen | unduh_dokumen | kirim_klarifikasi
            $table->foreignId('dokumen_bukti_id')->nullable()->constrained('dokumen_bukti')->nullOnDelete();
            $table->string('kode_butir', 50)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->timestamp('diakses_pada');
            $table->timestamps();

            $table->index(['akses_asesor_id', 'aksi', 'diakses_pada']);
        });

        Schema::create('klarifikasi_asesor', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pengajuan_akreditasi_id')->constrained('pengajuan_akreditasi')->cascadeOnDelete();
            $table->foreignId('akses_asesor_id')->nullable()->constrained('akses_asesor')->nullOnDelete();
            $table->foreignId('butir_instrumen_id')->nullable()->constrained('butir_instrumen')->nullOnDelete();
            $table->string('kode_butir', 50)->nullable();
            $table->text('pertanyaan_asesor');
            $table->text('jawaban_prodi')->nullable();
            $table->foreignId('dokumen_bukti_id')->nullable()->constrained('dokumen_bukti')->nullOnDelete();
            $table->foreignId('dijawab_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('dijawab_pada')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('klarifikasi_asesor');
        Schema::dropIfExists('log_akses_asesor');
        Schema::dropIfExists('akses_asesor');
        Schema::dropIfExists('pengajuan_akreditasi');
    }
};
