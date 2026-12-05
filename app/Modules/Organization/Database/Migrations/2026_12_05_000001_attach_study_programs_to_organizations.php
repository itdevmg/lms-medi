<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Fakultas dan departemen dihapus dari lingkup (D99): program studi langsung milik organisasi dan dosen terikat ke
 * organisasi. Migrasi ini hanya MENAMBAH `study_programs.organization_id` (diisi dari departemen lama) dan
 * MELONGGARKAN `department_id` (study_programs, staff_profiles) menjadi nullable. Tabel `faculties` dan `departments`
 * serta datanya tidak disentuh.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_programs', function (Blueprint $table) {
            $table->foreignId('organization_id')->nullable()->after('id')->constrained('organizations');
        });

        DB::table('study_programs')->whereNull('organization_id')->update([
            'organization_id' => DB::raw('(select organization_id from departments where departments.id = study_programs.department_id)'),
        ]);

        Schema::table('study_programs', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable()->change();
        });

        Schema::table('staff_profiles', function (Blueprint $table) {
            $table->unsignedBigInteger('department_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        // Sengaja kosong: melonggarkan kolom tidak dapat dibalik tanpa risiko kehilangan data program studi/profil baru.
    }
};
