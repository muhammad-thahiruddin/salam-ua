<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('unit_id')->nullable()->after('password')->constrained('units')->nullOnDelete();
            $table->foreignId('prodi_id')->nullable()->after('unit_id')->constrained('prodi')->nullOnDelete();
            $table->string('nidn', 30)->nullable()->after('prodi_id');
            $table->string('no_wa', 30)->nullable()->after('nidn');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prodi_id');
            $table->dropConstrainedForeignId('unit_id');
            $table->dropColumn(['nidn', 'no_wa']);
        });
    }
};
