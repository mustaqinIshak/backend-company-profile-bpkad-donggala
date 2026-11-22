<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kerangka_kinerjas', function (Blueprint $table) {
            $table->id();
            $table->year('tahun_anggaran')->index();
            $table->foreignId('bidang_id')->constrained('bidangs')->onDelete('cascade');
            $table->foreignId('program_id')->constrained('programs')->onDelete('cascade');
            $table->foreignId('kegiatan_id')->nullable()->constrained('kegiatans')->onDelete('cascade');
            $table->foreignId('sub_kegiatan_id')->nullable()->constrained('subkegiatans')->onDelete('cascade');
            $table->enum('jenis_level', ['program', 'kegiatan', 'sub_kegiatan']);
            $table->foreignId('indikator_id')->nullable()->constrained('indikators')->onDelete('cascade');
            $table->enum('sifat_indikator', ['kumulatif', 'non_kumulatif'])->default('kumulatif');
            $table->decimal('target_capaian', 15, 2)->default(0);
            $table->string('satuan')->nullable();
            $table->decimal('pagu_indikatif', 18, 2)->default(0);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(
                ['tahun_anggaran', 'bidang_id', 'program_id', 'kegiatan_id', 'sub_kegiatan_id', 'indikator_id'],
                'unique_kerangka_item'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kerangka_kinerjas');
    }
};
