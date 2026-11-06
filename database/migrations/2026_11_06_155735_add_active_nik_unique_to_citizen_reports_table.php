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
        Schema::table('citizen_reports', function (Blueprint $table) {
            // One NIK may only have one active report at a time. Rejected and
            // revoked rows keep their history while freeing the NIK to resubmit.
            $table->string('active_nik', 16)->nullable()
                ->virtualAs("case when status in ('pending', 'approved') then nik end")
                ->unique();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('citizen_reports', function (Blueprint $table) {
            $table->dropUnique(['active_nik']);
            $table->dropColumn('active_nik');
        });
    }
};
