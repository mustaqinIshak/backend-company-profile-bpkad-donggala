<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subkegiatan_indikator', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subkegiatan_id')->constrained('subkegiatans')->onDelete('cascade');
            $table->foreignId('indikator_id')->constrained('indikators')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['subkegiatan_id', 'indikator_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('subkegiatan_indikator');
    }
};
