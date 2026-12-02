<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // true = nama/foto sudah diubah manual di landing page,
        // jadi tidak ditimpa lagi oleh data di "Calon & Tipe".
        Schema::table('landing_candidates', function (Blueprint $table) {
            $table->boolean('name_custom')->default(false)->after('name');
            $table->boolean('photo_custom')->default(false)->after('photo');
        });
    }

    public function down(): void
    {
        Schema::table('landing_candidates', function (Blueprint $table) {
            $table->dropColumn(['name_custom', 'photo_custom']);
        });
    }
};