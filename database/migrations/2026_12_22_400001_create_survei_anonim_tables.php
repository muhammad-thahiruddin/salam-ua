<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('survei', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('judul');
            $table->string('jenis', 40);
            $table->unsignedSmallInteger('tahun');
            $table->string('semester', 20)->nullable(); // Ganjil | Genap | Tahunan
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->boolean('wajib_siakad')->default(false);
            $table->unsignedSmallInteger('ambang_anonimitas')->default(5);
            $table->decimal('ambang_ptk', 3, 2)->default(3.00);
            $table->date('tanggal_buka')->nullable();
            $table->date('tanggal_tutup')->nullable();
            $table->boolean('aktif')->default(true);
            $table->text('deskripsi')->nullable();
            $table->timestamps();
        });

        Schema::create('pertanyaan_survei', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survei_id')->constrained('survei')->cascadeOnDelete();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->string('kode', 30);
            $table->string('dimensi', 100)->nullable();
            $table->text('teks');
            $table->string('tipe', 30)->default('likert_4'); // likert_4 | likert_5 | pilihan | angka | isian
            $table->json('opsi_json')->nullable();
            $table->boolean('wajib')->default(true);
            $table->timestamps();
        });

        // TABEL PARTISIPASI: mencatat SIAPA sudah mengisi (terpisah total dari jawaban)
        Schema::create('survei_partisipasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survei_id')->constrained('survei')->cascadeOnDelete();
            $table->string('identifier_hash', 64); // sha256(nim/nidn/email)
            $table->string('kode_responden', 60); // NIM / NIDN / Email (untuk cek syarat KHS SIAKAD)
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->string('token_bukti', 64)->unique(); // QR bukti pengisian fallback SIAKAD
            $table->timestamp('selesai_pada');
            $table->timestamps();

            $table->unique(['survei_id', 'identifier_hash'], 'survei_partisipan_unique');
            $table->index(['kode_responden', 'survei_id']);
        });

        // TABEL RESPONS ANONIM: TANPA relasi ke users maupun survei_partisipasi!
        Schema::create('survei_respons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('survei_id')->constrained('survei')->cascadeOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->string('konteks_kelompok', 120)->nullable(); // mis. Nama MK/Dosen (EDOM) atau Angkatan
            $table->json('jawaban_json');
            $table->unsignedInteger('urutan_acak')->default(0);
            $table->timestamp('dikirim_pada');
            $table->timestamps();

            $table->index(['survei_id', 'prodi_id', 'konteks_kelompok']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('survei_respons');
        Schema::dropIfExists('survei_partisipasi');
        Schema::dropIfExists('pertanyaan_survei');
        Schema::dropIfExists('survei');
    }
};
