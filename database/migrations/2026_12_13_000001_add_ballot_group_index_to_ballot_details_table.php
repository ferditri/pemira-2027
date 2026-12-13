<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table("ballot_details", function (Blueprint $table) {
            $table->index(["ballot_id", "group_id"], "ballot_details_ballot_group_index");
        });
    }

    public function down(): void
    {
        Schema::table("ballot_details", function (Blueprint $table) {
            $table->dropIndex("ballot_details_ballot_group_index");
        });
    }
};
