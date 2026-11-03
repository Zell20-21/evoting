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
        Schema::create('candidates', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('ballot_number')->unique();
            $table->string('bupati_name');
            $table->string('vice_bupati_name');
            $table->string('photo_path')->nullable();
            $table->text('vision');
            $table->text('mission');
            $table->text('party_endorsements')->nullable();
            $table->unsignedBigInteger('votes_count')->default(0);
            $table->decimal('vote_percentage', 5, 2)->default(0.00);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('candidates');
    }
};
