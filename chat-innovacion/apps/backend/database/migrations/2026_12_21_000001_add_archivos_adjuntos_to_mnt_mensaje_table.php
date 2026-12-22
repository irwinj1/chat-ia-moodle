<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mnt_mensaje', function (Blueprint $table) {
            $table->json('archivos_adjuntos')->nullable()->after('fuentes_web');
        });
    }

    public function down(): void
    {
        Schema::table('mnt_mensaje', function (Blueprint $table) {
            $table->dropColumn('archivos_adjuntos');
        });
    }
};
