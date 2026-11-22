<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Create pivot table for bidang-program many-to-many relationship
        Schema::create('bidang_program', function (Blueprint $table) {
            $table->id();
            $table->foreignId('bidang_id')->constrained('bidangs')->onDelete('cascade');
            $table->foreignId('program_id')->constrained('programs')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['bidang_id', 'program_id']);
        });

        // Drop the foreign key and column from programs table
        Schema::table('programs', function (Blueprint $table) {
            $table->dropForeignKey(['bidang_id']);
            $table->dropColumn('bidang_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bidang_program');

        Schema::table('programs', function (Blueprint $table) {
            $table->foreignId('bidang_id')->after('id')->constrained('bidangs')->onDelete('cascade');
        });
    }
};
