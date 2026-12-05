<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tambahan jatah attempt untuk satu peserta pada satu quiz (diberikan pengajar; tercatat audit). Attempt lama tidak diubah.
        Schema::create('quiz_extra_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('quiz_id')->constrained('quizzes');
            $table->foreignId('user_id')->constrained('users');
            $table->unsignedTinyInteger('extra')->default(0);
            $table->foreignId('granted_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['quiz_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('quiz_extra_attempts');
    }
};
