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
        // For demo purposes, assign first kegiatan to all subkegiatans that have kegiatan_id = 0
        // In production, this should be data cleaned up properly
        DB::table('subkegiatans')
            ->where('kegiatan_id', 0)
            ->update(['kegiatan_id' => 1]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to 0 if rollback
        DB::table('subkegiatans')
            ->where('kegiatan_id', 1)
            ->update(['kegiatan_id' => 0]);
    }
};
