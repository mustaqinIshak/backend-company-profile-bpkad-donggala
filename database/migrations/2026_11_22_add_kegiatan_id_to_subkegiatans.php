<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add kegiatan_id column to subkegiatans table if it doesn't exist
        if (Schema::hasTable('subkegiatans') && !Schema::hasColumn('subkegiatans', 'kegiatan_id')) {
            Schema::table('subkegiatans', function (Blueprint $table) {
                // Add nullable foreign key first
                $table->foreignId('kegiatan_id')
                    ->nullable()
                    ->constrained('kegiatans')
                    ->onDelete('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('subkegiatans') && Schema::hasColumn('subkegiatans', 'kegiatan_id')) {
            Schema::table('subkegiatans', function (Blueprint $table) {
                $table->dropForeign(['kegiatan_id']);
                $table->dropColumn('kegiatan_id');
            });
        }
    }
};
