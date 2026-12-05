<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Batas akses eksplisit (kosong = tanpa batas). Diisi saat mendaftar; dapat diperpanjang admin (tercatat audit).
        Schema::table('enrollments', function (Blueprint $table) {
            $table->timestamp('access_expires_at')->nullable()->after('completed_at');
        });

        // Backfill: enrollment akademik yang sudah ada = enrolled_at + masa akses (nilai yang dulu dihitung dinamis).
        $months = (int) config('learning.access_months', 12);
        DB::update(
            'update enrollments join classes on classes.id = enrollments.class_id join courses on courses.id = classes.course_id '
            .'set enrollments.access_expires_at = date_add(enrollments.enrolled_at, interval ? month) '
            ."where courses.context = 'academic' and enrollments.enrolled_at is not null",
            [$months],
        );
    }

    public function down(): void
    {
        Schema::table('enrollments', function (Blueprint $table) {
            $table->dropColumn('access_expires_at');
        });
    }
};
