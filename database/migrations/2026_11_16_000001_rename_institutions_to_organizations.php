<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * "Institusi" menjadi "Organisasi" (D57): satu istilah di seluruh sistem. Mengganti nama tabel dan kolom;
 * MySQL/InnoDB memperbarui kunci asing yang menunjuk ke tabel itu. Tidak ada baris yang dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::rename('institutions', 'organizations');

        foreach (['faculties', 'departments'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('institution_id', 'organization_id');
            });
        }
    }

    public function down(): void
    {
        foreach (['faculties', 'departments'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->renameColumn('organization_id', 'institution_id');
            });
        }

        Schema::rename('organizations', 'institutions');
    }
};
