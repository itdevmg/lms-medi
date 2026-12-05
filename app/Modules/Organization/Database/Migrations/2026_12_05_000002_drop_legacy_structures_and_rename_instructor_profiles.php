<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membuang struktur yang tidak dipakai lagi setelah sistem dikhususkan untuk LMS kampus (D92–D100), atas izin tertulis
 * pemilik (5 Des 2026; sistem belum berjalan dan data masih demo):
 *  - tabel `departments`, `faculties`, `positions` (fakultas/departemen/jabatan dihapus dari lingkup);
 *  - kolom `study_programs.department_id` dan `staff_profiles.department_id` (beserta foreign key);
 *  - kolom `classes.join_code`, `classes.starts_on`, `classes.ends_on` (kode join dihapus; periode kelas = semester);
 *  - tabel `staff_profiles` diganti nama menjadi `instructor_profiles` (profil dosen).
 * Cadangan dibuat sebelum migrasi ini dijalankan. Tidak dapat dibalik (down kosong): pulihkan dari cadangan bila perlu.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('study_programs', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
        });

        Schema::table('staff_profiles', function (Blueprint $table) {
            $table->dropForeign(['department_id']);
            $table->dropColumn('department_id');
        });

        Schema::table('classes', function (Blueprint $table) {
            $table->dropColumn(['join_code', 'starts_on', 'ends_on']);
        });

        Schema::dropIfExists('positions');
        Schema::dropIfExists('departments');
        Schema::dropIfExists('faculties');

        Schema::rename('staff_profiles', 'instructor_profiles');
    }

    public function down(): void
    {
        // Sengaja kosong: struktur yang dibuang tidak dapat dipulihkan otomatis; gunakan cadangan database.
    }
};
