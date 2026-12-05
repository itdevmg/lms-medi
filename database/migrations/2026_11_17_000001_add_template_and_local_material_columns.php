<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * M4b — konten bersama, kelas terpisah: course dapat ditandai template pusat, dan materi dapat
 * bersifat lokal (milik satu class). class_id null = materi inti course. Additive; tidak ada baris dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('courses', function (Blueprint $table) {
            $table->boolean('is_template')->default(false)->after('status')->index();
        });

        Schema::table('learning_materials', function (Blueprint $table) {
            $table->foreignId('class_id')->nullable()->after('lesson_id')->constrained('classes');
            $table->index(['lesson_id', 'class_id']);
        });
    }

    public function down(): void
    {
        Schema::table('learning_materials', function (Blueprint $table) {
            $table->dropForeign(['class_id']);
            $table->dropIndex(['lesson_id', 'class_id']);
            $table->dropColumn('class_id');
        });

        Schema::table('courses', function (Blueprint $table) {
            $table->dropColumn('is_template');
        });
    }
};
