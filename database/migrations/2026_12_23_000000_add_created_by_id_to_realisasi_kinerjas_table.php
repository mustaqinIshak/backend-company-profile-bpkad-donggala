<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('realisasi_kinerjas', function (Blueprint $table) {
            $table->foreignId('created_by_id')
                ->nullable()
                ->after('keterangan')
                ->constrained('admins')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('realisasi_kinerjas', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by_id');
        });
    }
};
