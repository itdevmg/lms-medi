<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tugas ditempatkan di sebuah modul/Week (kosong = tugas lepas di bagian "Tambahan").
        Schema::table('assignments', function (Blueprint $table) {
            $table->foreignId('course_module_id')->nullable()->after('class_id')->constrained('course_modules');
        });
    }

    public function down(): void
    {
        Schema::table('assignments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('course_module_id');
        });
    }
};
