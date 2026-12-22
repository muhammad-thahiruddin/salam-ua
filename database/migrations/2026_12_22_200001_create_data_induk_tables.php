<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dosen', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->string('nidn', 30)->nullable()->unique();
            $table->string('nama');
            $table->string('pendidikan_terakhir', 20)->default('S2');
            $table->string('jabatan_akademik', 30)->default('asisten_ahli');
            $table->string('status_kepegawaian', 30)->default('dtps');
            $table->boolean('sertifikat_pendidik')->default(false);
            $table->boolean('sertifikat_profesi')->default(false);
            $table->string('bidang_keahlian')->nullable();
            $table->decimal('ewmp', 5, 2)->nullable();
            $table->boolean('aktif')->default(true);
            $table->string('sumber_data', 30)->default('manual');
            $table->timestamp('sinkron_terakhir')->nullable();
            $table->timestamps();

            $table->index(['prodi_id', 'status_kepegawaian', 'aktif']);
        });

        Schema::create('rekap_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedInteger('daya_tampung')->default(0);
            $table->unsignedInteger('pendaftar')->default(0);
            $table->unsignedInteger('lulus_seleksi')->default(0);
            $table->unsignedInteger('mahasiswa_baru')->default(0);
            $table->unsignedInteger('mahasiswa_aktif')->default(0);
            $table->unsignedInteger('mahasiswa_asing')->default(0);
            $table->unsignedInteger('lulusan')->default(0);
            $table->decimal('ipk_rata_rata', 4, 2)->nullable();
            $table->decimal('masa_studi_rata_rata', 4, 2)->nullable();
            $table->unsignedInteger('lulus_tepat_waktu')->default(0);
            $table->decimal('waktu_tunggu_bulan', 5, 2)->nullable();
            $table->decimal('kesesuaian_bidang_persen', 5, 2)->nullable();
            $table->string('sumber_data', 30)->default('manual');
            $table->timestamp('sinkron_terakhir')->nullable();
            $table->timestamps();

            $table->unique(['prodi_id', 'tahun']);
        });

        Schema::create('publikasi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->foreignId('dosen_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->string('judul', 500);
            $table->string('penulis')->nullable();
            $table->string('jenis', 50);
            $table->string('nama_penerbit_jurnal')->nullable();
            $table->unsignedInteger('jumlah_sitasi')->default(0);
            $table->boolean('melibatkan_mahasiswa')->default(false);
            $table->string('url_doi', 500)->nullable();
            $table->string('sumber_data', 30)->default('manual');
            $table->timestamps();

            $table->index(['prodi_id', 'tahun', 'jenis']);
        });

        Schema::create('penelitian_pkm', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->foreignId('ketua_dosen_id')->nullable()->constrained('dosen')->nullOnDelete();
            $table->string('kategori', 20); // penelitian | pkm
            $table->unsignedSmallInteger('tahun');
            $table->string('judul', 500);
            $table->string('sumber_dana', 30)->default('internal_pt');
            $table->unsignedBigInteger('jumlah_dana')->default(0);
            $table->boolean('melibatkan_mahasiswa')->default(false);
            $table->unsignedInteger('jumlah_mahasiswa')->default(0);
            $table->boolean('diintegrasikan_pembelajaran')->default(false);
            $table->text('luaran')->nullable();
            $table->string('sumber_data', 30)->default('manual');
            $table->timestamps();

            $table->index(['prodi_id', 'kategori', 'tahun']);
        });

        Schema::create('kerja_sama', function (Blueprint $table) {
            $table->id();
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->foreignId('prodi_id')->nullable()->constrained('prodi')->nullOnDelete();
            $table->string('mitra');
            $table->string('tingkat', 30);
            $table->string('bidang', 30);
            $table->string('jenis_dokumen', 20)->default('MoA');
            $table->string('nomor_dokumen')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_berakhir')->nullable();
            $table->text('manfaat_implementasi')->nullable();
            $table->string('sumber_data', 30)->default('manual');
            $table->timestamps();

            $table->index(['prodi_id', 'tingkat', 'bidang']);
        });

        Schema::create('prestasi_mahasiswa', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->string('nama_kegiatan');
            $table->string('nama_mahasiswa');
            $table->string('kategori', 20)->default('akademik'); // akademik | non_akademik
            $table->string('tingkat', 30);
            $table->string('capaian');
            $table->string('sumber_data', 30)->default('manual');
            $table->timestamps();

            $table->index(['prodi_id', 'tahun', 'tingkat']);
        });

        Schema::create('keuangan_prodi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('prodi_id')->constrained('prodi')->cascadeOnDelete();
            $table->unsignedSmallInteger('tahun');
            $table->unsignedBigInteger('dana_operasional_pendidikan')->default(0);
            $table->unsignedBigInteger('dana_penelitian')->default(0);
            $table->unsignedBigInteger('dana_pkm')->default(0);
            $table->unsignedBigInteger('dana_investasi_sdm')->default(0);
            $table->unsignedBigInteger('dana_investasi_sarpras')->default(0);
            $table->string('sumber_data', 30)->default('manual');
            $table->timestamps();

            $table->unique(['prodi_id', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keuangan_prodi');
        Schema::dropIfExists('prestasi_mahasiswa');
        Schema::dropIfExists('kerja_sama');
        Schema::dropIfExists('penelitian_pkm');
        Schema::dropIfExists('publikasi');
        Schema::dropIfExists('rekap_mahasiswa');
        Schema::dropIfExists('dosen');
    }
};
