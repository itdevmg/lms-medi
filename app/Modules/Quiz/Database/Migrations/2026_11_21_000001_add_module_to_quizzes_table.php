<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Quiz penutup sebuah modul/week (kosong = quiz lepas di akhir course).
        Schema::table('quizzes', function (Blueprint $table) {
            $table->foreignId('course_module_id')->nullable()->after('class_id')->constrained('course_modules');
        });
    }

    public function down(): void
    {
        Schema::table('quizzes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_module_id');
        });
    }
};
