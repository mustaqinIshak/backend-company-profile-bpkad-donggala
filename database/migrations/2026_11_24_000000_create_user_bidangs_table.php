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
        Schema::dropIfExists('user_bidangs');
        
        Schema::create('user_bidangs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('bidang_id');
            $table->boolean('is_primary')->default(false)->comment('Bidang utama user');
            $table->timestamps();
            $table->softDeletes();

            // Foreign Keys
            $table->foreign('user_id')
                ->references('id')
                ->on('admins')
                ->onDelete('cascade');

            $table->foreign('bidang_id')
                ->references('id')
                ->on('bidangs')
                ->onDelete('restrict');

            // Indexes
            $table->index('user_id');
            $table->index('bidang_id');
            $table->index('deleted_at');
            $table->unique(['user_id', 'bidang_id', 'deleted_at']);
        });

        // Note: Primary bidang uniqueness enforced in application layer
        // MariaDB/MySQL doesn't support conditional unique constraints natively
        // See UserBidang::markAsPrimary() for application-level enforcement
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_bidangs');
    }
};
