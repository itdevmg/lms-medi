<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Riwayat belajar append-only (materi selesai, quiz/tugas dikumpulkan, course selesai). Retensi: diringkas/diarsipkan
        // setelah 1 tahun hanya dengan persetujuan tertulis (doc/ops/03); tidak pernah dihapus otomatis.
        Schema::create('learning_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('class_id')->constrained('classes');
            $table->foreignId('organization_id')->nullable()->constrained('organizations');
            $table->foreignId('branch_id')->nullable()->constrained('branches');
            $table->string('event', 40);
            $table->string('subject_type', 30)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['class_id', 'user_id']);
            $table->index(['user_id', 'created_at']);
            $table->index(['organization_id', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('learning_histories');
    }
};
