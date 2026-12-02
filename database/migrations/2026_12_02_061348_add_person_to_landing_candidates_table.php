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
        // 1 = Ketua saja, 2 = Wakil saja, NULL = pasangan digabung
        Schema::table('landing_candidates', function (Blueprint $table) {
            $table->unsignedTinyInteger('person')->nullable()->after('candidate_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('landing_candidates', function (Blueprint $table) {
            $table->dropColumn('person');
        });
    }
};