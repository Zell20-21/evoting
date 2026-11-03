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
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('dapil');
            $table->unsignedInteger('total_tps')->default(0);
            $table->unsignedBigInteger('total_dpt')->default(0);
            $table->unsignedBigInteger('votes_count')->default(0);
            $table->unsignedInteger('tps_completed')->default(0);
            $table->decimal('persentase', 5, 2)->default(0.00);
            $table->string('status', 50)->default('Belum Dimulai');
            $table->decimal('lat', 10, 7);
            $table->decimal('lng', 10, 7);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('districts');
    }
};
