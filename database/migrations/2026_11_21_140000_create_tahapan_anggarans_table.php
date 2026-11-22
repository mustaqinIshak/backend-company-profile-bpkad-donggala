<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tahapan_anggarans', function (Blueprint $table) {
            $table->id();
            $table->year('tahun_anggaran')->index();
            $table->string('nama_tahapan');
            $table->tinyInteger('urutan')->default(1);
            $table->tinyInteger('berlaku_mulai_triwulan')->default(1);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tahapan_anggarans');
    }
};
