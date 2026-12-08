<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tahapan_anggarans', function (Blueprint $table) {
            $table->dropUnique('tahapan_anggarans_tahun_triwulan_unique');
            $table->unique(
                ['tahun_anggaran', 'berlaku_mulai_triwulan', 'urutan', 'deleted_at'],
                'tahapan_anggarans_tahun_triwulan_urutan_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('tahapan_anggarans', function (Blueprint $table) {
            $table->dropUnique('tahapan_anggarans_tahun_triwulan_urutan_unique');
            $table->unique(
                ['tahun_anggaran', 'berlaku_mulai_triwulan', 'deleted_at'],
                'tahapan_anggarans_tahun_triwulan_unique'
            );
        });
    }
};
