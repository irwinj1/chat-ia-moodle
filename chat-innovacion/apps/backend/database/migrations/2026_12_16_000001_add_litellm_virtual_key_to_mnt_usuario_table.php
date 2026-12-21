<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mnt_usuario', function (Blueprint $table) {
            // Laravel's encrypted cast expands values; use TEXT and never expose it in API resources.
            $table->text('litellm_virtual_key')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('mnt_usuario', function (Blueprint $table) {
            $table->dropColumn('litellm_virtual_key');
        });
    }
};
