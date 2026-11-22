<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('realisasi_kinerjas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kerangka_kinerja_id')->constrained('kerangka_kinerjas')->onDelete('cascade');
            $table->tinyInteger('triwulan');
            $table->decimal('realisasi_capaian', 15, 2)->default(0);
            $table->decimal('realisasi_anggaran', 18, 2)->default(0);
            $table->text('keterangan')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['kerangka_kinerja_id', 'triwulan'],
                'unique_kerangka_triwulan'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('realisasi_kinerjas');
    }
};
