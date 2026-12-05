<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menambah kolom cakupan organization_id (+ branch_id) pada tabel inti yang sudah ada, bersifat additive:
 * tidak ada baris yang dihapus. Data lama diisi dari relasi yang sudah ada (course → organisasi, profil → departemen);
 * cabang dibiarkan null (= tanpa cabang spesifik) sampai diatur.
 */
return new class extends Migration
{
    private const TABLES = ['courses', 'classes', 'student_profiles', 'staff_profiles'];

    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('organization_id')->nullable()->constrained('institutions');
                $table->foreignId('branch_id')->nullable()->constrained('branches');
                $table->index(['organization_id', 'branch_id']);
            });
        }

        $this->backfill();
    }

    private function backfill(): void
    {
        // Satu-satunya organisasi yang ada saat ini dipakai untuk course lama (ambigu bila lebih dari satu: dibiarkan null).
        if (DB::table('institutions')->count() === 1) {
            DB::table('courses')->whereNull('organization_id')->update(['organization_id' => DB::table('institutions')->value('id')]);
        }

        DB::statement('UPDATE classes c JOIN courses co ON co.id = c.course_id SET c.organization_id = co.organization_id WHERE c.organization_id IS NULL');
        DB::statement('UPDATE student_profiles sp JOIN study_programs p ON p.id = sp.study_program_id JOIN departments d ON d.id = p.department_id SET sp.organization_id = d.institution_id WHERE sp.organization_id IS NULL');
        DB::statement('UPDATE staff_profiles sp JOIN departments d ON d.id = sp.department_id SET sp.organization_id = d.institution_id WHERE sp.organization_id IS NULL');
    }

    public function down(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) use ($name) {
                $table->dropForeign(['organization_id']);
                $table->dropForeign(['branch_id']);
                $table->dropIndex($name.'_organization_id_branch_id_index');
                $table->dropColumn(['organization_id', 'branch_id']);
            });
        }
    }
};
