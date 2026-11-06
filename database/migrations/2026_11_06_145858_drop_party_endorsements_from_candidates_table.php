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
        if (Schema::hasColumn('candidates', 'party_endorsements')) {
            Schema::table('candidates', function (Blueprint $table) {
                $table->dropColumn('party_endorsements');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumn('candidates', 'party_endorsements')) {
            Schema::table('candidates', function (Blueprint $table) {
                $table->text('party_endorsements')->nullable()->after('mission');
            });
        }
    }
};
