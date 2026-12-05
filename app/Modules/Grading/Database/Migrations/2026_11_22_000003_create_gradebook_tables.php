<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Komponen nilai per class (dibuat otomatis dari tugas/quiz terbit). Bobot dalam persen; terbit per komponen.
        Schema::create('grade_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes');
            $table->foreignId('organization_id')->nullable()->constrained('organizations');
            $table->foreignId('branch_id')->nullable()->constrained('branches');
            $table->string('source_type', 20);
            $table->unsignedBigInteger('source_id');
            $table->string('name', 255);
            $table->decimal('weight', 5, 2)->default(0);
            $table->decimal('max_score', 7, 2);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['class_id', 'source_type', 'source_id']);
            $table->index(['organization_id', 'branch_id']);
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_item_id')->constrained('grade_items');
            $table->foreignId('user_id')->constrained('users');
            $table->decimal('score', 7, 2);
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users');
            $table->timestamps();

            $table->unique(['grade_item_id', 'user_id']);
        });

        // Append-only: setiap perubahan nilai (otomatis maupun manual) tercatat (doc/security/07 §4).
        Schema::create('grade_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grade_id')->constrained('grades');
            $table->decimal('old_score', 7, 2)->nullable();
            $table->decimal('new_score', 7, 2);
            $table->foreignId('changed_by')->nullable()->constrained('users');
            $table->string('reason', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('grade_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grade_histories');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('grade_items');
    }
};
