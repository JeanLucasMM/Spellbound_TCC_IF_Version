<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('character_spells', function (Blueprint $table) {
            $table->boolean('always_prepared')->default(false);
            $table->boolean('cast_without_slot')->default(false);
            $table->unsignedSmallInteger('free_casts_max')->default(0);
            $table->unsignedSmallInteger('free_casts_current')->default(0);
            $table->string('free_casts_recovery', 16)->default('manual');
        });
        Schema::create('spell_loadouts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('description', 255)->nullable();
            $table->json('spell_ids');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spell_loadouts');
        Schema::table('character_spells', function (Blueprint $table) {
            $table->dropColumn(['always_prepared', 'cast_without_slot', 'free_casts_max', 'free_casts_current', 'free_casts_recovery']);
        });
    }
};
