<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Membership code of whoever recorded the visit. Visits filed before this column existed stay null.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('eftkads', function (Blueprint $table) {
            $table->string('created_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('eftkads', function (Blueprint $table) {
            $table->dropColumn('created_by');
        });
    }
};
