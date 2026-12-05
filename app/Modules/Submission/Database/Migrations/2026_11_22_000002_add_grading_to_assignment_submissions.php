<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->boolean('is_late')->default(false)->after('status');
            $table->decimal('score', 7, 2)->nullable()->after('size_bytes');
            $table->decimal('final_score', 7, 2)->nullable()->after('score');
            $table->text('feedback')->nullable()->after('final_score');
            $table->foreignId('graded_by')->nullable()->after('feedback')->constrained('users');
            $table->timestamp('graded_at')->nullable()->after('graded_by');
        });

        // Keterlambatan kini disimpan sendiri (status berubah menjadi graded saat dinilai).
        DB::table('assignment_submissions')->where('status', 'late')->update(['is_late' => true]);
    }

    public function down(): void
    {
        Schema::table('assignment_submissions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('graded_by');
            $table->dropColumn(['is_late', 'score', 'final_score', 'feedback', 'graded_at']);
        });
    }
};
