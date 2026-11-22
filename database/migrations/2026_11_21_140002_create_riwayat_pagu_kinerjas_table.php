<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_pagu_kinerjas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kerangka_kinerja_id')->constrained('kerangka_kinerjas')->onDelete('cascade');
            $table->foreignId('tahapan_anggaran_id')->constrained('tahapan_anggarans')->onDelete('cascade');
            $table->decimal('target_capaian', 15, 2);
            $table->decimal('pagu_anggaran', 18, 2)->default(0);
            $table->string('dasar_perubahan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['kerangka_kinerja_id', 'tahapan_anggaran_id'],
                'unique_kerangka_tahapan'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_pagu_kinerjas');
    }
};
