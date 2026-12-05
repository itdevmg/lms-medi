<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Rombongan: mahasiswa sama program studi + angkatan + cabang (anggota = profil mahasiswa yang cocok; tidak ada tabel anggota).
        Schema::create('cohorts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations');
            $table->foreignId('branch_id')->constrained('branches');
            $table->foreignId('study_program_id')->constrained('study_programs');
            $table->unsignedSmallInteger('cohort_year');
            $table->string('name', 255);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['study_program_id', 'cohort_year', 'branch_id']);
            $table->index(['organization_id', 'branch_id']);
        });

        // Paket matkul: course apa saja yang diikuti satu program studi pada satu semester (ditetapkan admin pusat).
        Schema::create('curriculum_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('organizations');
            $table->foreignId('study_program_id')->constrained('study_programs');
            $table->foreignId('semester_id')->constrained('semesters');
            $table->foreignId('course_id')->constrained('courses');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['study_program_id', 'semester_id', 'course_id']);
        });

        // Satu class per (matkul, rombongan): class yang dibuat otomatis oleh pendaftaran rombongan menautkan rombongannya.
        Schema::table('classes', function (Blueprint $table) {
            $table->foreignId('cohort_id')->nullable()->after('branch_id')->constrained('cohorts');
            $table->unique(['course_id', 'cohort_id']);
        });
    }

    public function down(): void
    {
        Schema::table('classes', function (Blueprint $table) {
            $table->dropUnique(['course_id', 'cohort_id']);
            $table->dropConstrainedForeignId('cohort_id');
        });
        Schema::dropIfExists('curriculum_items');
        Schema::dropIfExists('cohorts');
    }
};
