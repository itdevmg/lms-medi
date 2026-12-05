<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Append-only (doc/security/07): attempt tidak diubah/dihapus; hanya status/waktu selesai yang ditetapkan server.
        Schema::create('quiz_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes');
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('organization_id')->nullable()->constrained('organizations');
            $table->foreignId('branch_id')->nullable()->constrained('branches');
            $table->unsignedTinyInteger('attempt_no');
            $table->string('status', 20);
            $table->timestamp('started_at');
            $table->timestamp('deadline_at')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->boolean('timed_out')->default(false);
            $table->json('layout');
            $table->timestamps();

            $table->unique(['quiz_id', 'user_id', 'attempt_no']);
            $table->index(['user_id', 'status']);
            $table->index(['organization_id', 'branch_id']);
        });

        // Satu jawaban per (attempt, soal): autosave memakai upsert sehingga aman bila terkirim ganda.
        Schema::create('quiz_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained('quiz_attempts');
            $table->foreignId('question_id')->constrained('questions');
            $table->foreignId('option_id')->nullable()->constrained('question_options');
            $table->text('text')->nullable();
            $table->unsignedInteger('seq')->default(0);
            $table->timestamp('answered_at');
            $table->timestamps();

            $table->unique(['attempt_id', 'question_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_answers');
        Schema::dropIfExists('quiz_attempts');
    }
};
