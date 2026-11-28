<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('character_spell_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('character_id')->constrained()->cascadeOnDelete();
            $table->string('type', 10);
            $table->unsignedTinyInteger('level');
            $table->unsignedTinyInteger('maximum');
            $table->unsignedTinyInteger('current');
            $table->timestamps();
            $table->unique(['character_id', 'type', 'level']);
        });

        Schema::table('characters', function (Blueprint $table) {
            $table->foreignId('concentration_spell_id')->nullable()->constrained('spells')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->dropConstrainedForeignId('concentration_spell_id');
        });
        Schema::dropIfExists('character_spell_slots');
    }
};
