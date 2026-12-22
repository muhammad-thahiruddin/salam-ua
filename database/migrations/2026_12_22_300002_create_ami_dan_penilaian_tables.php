<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('siklus_ami', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 30)->unique();
            $table->string('nama');
            $table->unsignedSmallInteger('tahun_ts');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->string('status', 20)->default('perencanaan'); // perencanaan | berjalan | selesai
            $table->string('nomor_surat_edaran')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('sesi_penilaian', function (Blueprint $table) {
            $table->id();
            $table->foreignId('siklus_ami_id')->nullable()->constrained('siklus_ami')->nullOnDelete();
            $table->string('jenis', 30)->default('ami');
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->foreignId('versi_instrumen_id')->constrained('versi_instrumen')->restrictOnDelete();
            $table->foreignId('snapshot_data_id')->nullable()->constrained('snapshot_data')->nullOnDelete();
            $table->date('tanggal_visitasi')->nullable();
            $table->string('sesi_waktu', 20)->nullable(); // pagi | siang
            $table->string('lokasi')->nullable();
            $table->string('status', 30)->default('persiapan');
            $table->decimal('nilai_akhir', 7, 2)->nullable();
            $table->string('prediksi_peringkat', 100)->nullable();
            $table->json('hasil_evaluasi_json')->nullable();
            $table->text('catatan_umum')->nullable();
            $table->string('token_verifikasi', 64)->unique();
            $table->timestamp('disetujui_auditee_pada')->nullable();
            $table->timestamp('disetujui_auditor_pada')->nullable();
            $table->timestamps();

            $table->index(['siklus_ami_id', 'prodi_id', 'jenis']);
        });

        Schema::create('penilai_sesi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_penilaian_id')->constrained('sesi_penilaian')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('peran', 30)->default('ketua_auditor'); // ketua_auditor | anggota_auditor | asesor_1 | asesor_2
            $table->string('nomor_surat_tugas')->nullable();
            $table->string('token_surat_tugas', 64)->unique();
            $table->timestamps();

            $table->unique(['sesi_penilaian_id', 'user_id']);
        });

        Schema::create('skor_butir', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_penilaian_id')->constrained('sesi_penilaian')->cascadeOnDelete();
            $table->foreignId('butir_instrumen_id')->constrained('butir_instrumen')->cascadeOnDelete();
            $table->decimal('skor_mandiri', 4, 2)->nullable();
            $table->decimal('skor_auditor', 4, 2)->nullable();
            $table->decimal('skor_otomatis', 4, 2)->nullable();
            $table->boolean('is_na')->default(false);
            $table->string('alasan_na')->nullable();
            $table->text('catatan_prodi')->nullable();
            $table->text('catatan_auditor')->nullable();
            $table->text('daftar_tilik')->nullable();
            $table->foreignId('dinilai_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['sesi_penilaian_id', 'butir_instrumen_id'], 'sesi_butir_unique');
        });

        Schema::create('skor_butir_dokumen_bukti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('skor_butir_id')->constrained('skor_butir')->cascadeOnDelete();
            $table->foreignId('dokumen_bukti_id')->constrained('dokumen_bukti')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['skor_butir_id', 'dokumen_bukti_id'], 'skor_bukti_unique');
        });

        Schema::create('temuan_audit', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sesi_penilaian_id')->constrained('sesi_penilaian')->cascadeOnDelete();
            $table->foreignId('butir_instrumen_id')->nullable()->constrained('butir_instrumen')->nullOnDelete();
            $table->foreignId('standar_spmi_id')->nullable()->constrained('standar_spmi')->nullOnDelete();
            $table->string('kode_temuan', 40);
            $table->string('kategori', 30); // kts_mayor | kts_minor | observasi | rekomendasi
            $table->text('uraian_temuan');
            $table->string('referensi_standar')->nullable();
            $table->text('akar_masalah')->nullable();
            $table->text('rencana_perbaikan')->nullable();
            $table->text('rencana_pencegahan')->nullable();
            $table->string('penanggung_jawab')->nullable();
            $table->date('tenggat_perbaikan')->nullable();
            $table->string('status', 30)->default('draf');
            $table->foreignId('bukti_penyelesaian_id')->nullable()->constrained('dokumen_bukti')->nullOnDelete();
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['sesi_penilaian_id', 'kategori', 'status']);
        });

        Schema::create('verifikasi_dokumen', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();
            $table->string('jenis_dokumen', 50); // surat_tugas_ami | formulir_temuan | berita_acara_ami
            $table->string('nomor_dokumen')->nullable();
            $table->string('judul');
            $table->string('penandatangan')->default('Ketua LPM Universitas Annuqayah');
            $table->json('metadata_json')->nullable();
            $table->string('hash_konten', 64)->nullable();
            $table->timestamp('diterbitkan_pada');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('verifikasi_dokumen');
        Schema::dropIfExists('temuan_audit');
        Schema::dropIfExists('skor_butir_dokumen_bukti');
        Schema::dropIfExists('skor_butir');
        Schema::dropIfExists('penilai_sesi');
        Schema::dropIfExists('sesi_penilaian');
        Schema::dropIfExists('siklus_ami');
    }
};
