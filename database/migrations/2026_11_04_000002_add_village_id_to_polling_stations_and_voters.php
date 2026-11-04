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
        Schema::table('polling_stations', function (Blueprint $table) {
            $table->foreignId('village_id')->nullable()->after('district_id')->constrained('villages')->nullOnDelete();
        });

        Schema::table('voters', function (Blueprint $table) {
            $table->foreignId('village_id')->nullable()->after('district_id')->constrained('villages')->nullOnDelete();
            $table->index(['village_id', 'has_voted']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('voters', function (Blueprint $table) {
            $table->dropForeign(['village_id']);
            $table->dropColumn('village_id');
        });

        Schema::table('polling_stations', function (Blueprint $table) {
            $table->dropForeign(['village_id']);
            $table->dropColumn('village_id');
        });
    }
};

