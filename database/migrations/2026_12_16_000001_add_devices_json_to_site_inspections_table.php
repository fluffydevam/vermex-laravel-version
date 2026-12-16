<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('site_inspections', function (Blueprint $table) {
            $table->json('devices_json')->nullable()->after('glue_trap_remarks');
        });
    }

    public function down(): void
    {
        Schema::table('site_inspections', function (Blueprint $table) {
            $table->dropColumn('devices_json');
        });
    }
};
