<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Delete ALL duplicate entries (including soft-deleted) before adding unique constraint
        // Keep only the first (oldest) entry for each tahun_anggaran + berlaku_mulai_triwulan combination
        DB::statement("
            DELETE FROM tahapan_anggarans 
            WHERE id NOT IN (
                SELECT id FROM (
                    SELECT MIN(id) as id 
                    FROM tahapan_anggarans 
                    GROUP BY tahun_anggaran, berlaku_mulai_triwulan
                ) as min_ids
            )
        ");

        Schema::table('tahapan_anggarans', function (Blueprint $table) {
            // Add unique constraint: cannot have duplicate tahun_anggaran + berlaku_mulai_triwulan
            // Note: This constraint applies to ALL records including soft-deleted ones.
            // To allow multiple active records with same combo but different deleted_at values,
            // we need to use a filtered unique index (MySQL 8.0.13+)
            $table->unique(['tahun_anggaran', 'berlaku_mulai_triwulan', 'deleted_at'], 'tahapan_anggarans_tahun_triwulan_unique');
        });
    }

    public function down(): void
    {
        Schema::table('tahapan_anggarans', function (Blueprint $table) {
            $table->dropUnique('tahapan_anggarans_tahun_triwulan_unique');
        });
    }
};
