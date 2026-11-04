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
        Schema::table('candidates', function (Blueprint $table) {
            $table->foreignId('village_id')->nullable()->after('id')->constrained('villages')->nullOnDelete();
            $table->dropUnique(['ballot_number']);
            $table->index(['village_id', 'ballot_number']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('candidates', function (Blueprint $table) {
            $table->dropIndex(['village_id', 'ballot_number']);
            $table->unique('ballot_number');
            $table->dropForeign(['village_id']);
            $table->dropColumn('village_id');
        });
    }
};

