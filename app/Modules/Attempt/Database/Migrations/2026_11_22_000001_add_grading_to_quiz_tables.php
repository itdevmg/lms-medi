<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->boolean('is_correct')->nullable()->after('seq');
            $table->decimal('points', 6, 2)->nullable()->after('is_correct');
            $table->text('feedback')->nullable()->after('points');
            $table->foreignId('graded_by')->nullable()->after('feedback')->constrained('users');
        });

        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->decimal('score', 6, 2)->nullable()->after('timed_out');
            $table->decimal('max_score', 6, 2)->nullable()->after('score');
            $table->timestamp('graded_at')->nullable()->after('max_score');
        });
    }

    public function down(): void
    {
        Schema::table('quiz_attempts', function (Blueprint $table) {
            $table->dropColumn(['score', 'max_score', 'graded_at']);
        });
        Schema::table('quiz_answers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('graded_by');
            $table->dropColumn(['is_correct', 'points', 'feedback']);
        });
    }
};
