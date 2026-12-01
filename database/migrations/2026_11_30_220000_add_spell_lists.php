<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->string('spell_list', 40)->nullable();
        });
        Schema::table('spells', function (Blueprint $table) {
            $table->json('class_lists')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('characters', fn (Blueprint $table) => $table->dropColumn('spell_list'));
        Schema::table('spells', fn (Blueprint $table) => $table->dropColumn('class_lists'));
    }
};
