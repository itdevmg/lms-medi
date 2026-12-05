<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Paket matkul berlaku untuk seluruh organisasi (cabang selalu kosong); kolom dibutuhkan oleh cakupan data bersama.
        Schema::table('curriculum_items', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('organization_id')->constrained('branches');
        });
    }

    public function down(): void
    {
        Schema::table('curriculum_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('branch_id');
        });
    }
};
