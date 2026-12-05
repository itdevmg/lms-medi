<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // "Organisasi" = baris pada tabel `institutions` (tidak di-rename; lihat DECISIONS D57).
        Schema::create('branches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('institutions');
            $table->string('code', 30);
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'code']);
        });

        Schema::create('positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->constrained('institutions');
            $table->string('name');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['organization_id', 'name']);
        });

        // Cakupan data pengguna. branch_id null = seluruh cabang pada organisasi itu.
        Schema::create('user_scopes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users');
            $table->foreignId('organization_id')->constrained('institutions');
            $table->foreignId('branch_id')->nullable()->constrained('branches');
            $table->timestamps();

            $table->unique(['user_id', 'organization_id', 'branch_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_scopes');
        Schema::dropIfExists('positions');
        Schema::dropIfExists('branches');
    }
};
