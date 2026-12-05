<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')->constrained('classes');
            $table->foreignId('organization_id')->nullable()->constrained('organizations');
            $table->foreignId('branch_id')->nullable()->constrained('branches');
            $table->string('title', 255);
            $table->text('description')->nullable();
            $table->dateTime('due_at')->nullable();
            $table->unsignedSmallInteger('max_score')->default(100);
            $table->string('late_policy', 20)->default('allow');
            $table->unsignedTinyInteger('late_penalty_percent')->nullable();
            $table->boolean('allow_resubmit')->default(false);
            $table->boolean('is_published')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->index(['class_id', 'is_published']);
            $table->index(['organization_id', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('assignments');
    }
};
