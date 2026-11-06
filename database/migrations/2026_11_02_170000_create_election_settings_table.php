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
        Schema::create('election_settings', function (Blueprint $table) {
            $table->id();
            $table->string('title')->default('Pemilihan Kepala Desa dan Wakil Kepala Desa Kabupaten Bogor');
            $table->string('current_phase', 50)->default('Berlangsung');
            $table->boolean('is_results_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamp('phase_updated_at')->nullable();
            $table->unsignedBigInteger('total_dpt')->default(3889441);
            $table->unsignedInteger('total_tps')->default(15288);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('election_settings');
    }
};
