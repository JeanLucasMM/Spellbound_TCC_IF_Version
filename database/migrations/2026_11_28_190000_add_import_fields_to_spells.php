<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('spell_collections', function (Blueprint $table) {
            $table->string('source_code', 40)->nullable()->unique();
        });
        Schema::table('spells', function (Blueprint $table) {
            $table->text('casting_time')->change();
            $table->text('range')->change();
            $table->text('duration')->change();
            $table->string('external_key', 200)->nullable()->unique();
            $table->unsignedInteger('source_page')->nullable();
            $table->json('description_data')->nullable();
            $table->json('higher_level_data')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('spells', function (Blueprint $table) {
            $table->dropUnique(['external_key']);
            $table->dropColumn(['external_key', 'source_page', 'description_data', 'higher_level_data']);
            $table->string('casting_time', 100)->change();
            $table->string('range', 100)->change();
            $table->string('duration', 100)->change();
        });
        Schema::table('spell_collections', function (Blueprint $table) {
            $table->dropUnique(['source_code']);
            $table->dropColumn('source_code');
        });
    }
};
