<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('spells', function (Blueprint $table) {
            $table->id();
            $table->foreignId('spell_collection_id')->constrained()->cascadeOnDelete();
            $table->string('name', 150);
            $table->unsignedTinyInteger('level');
            $table->string('school', 30);
            $table->string('casting_time', 100);
            $table->string('range', 100);
            $table->string('duration', 100);
            $table->boolean('concentration')->default(false);
            $table->boolean('ritual')->default(false);
            $table->string('components', 30)->nullable();
            $table->text('materials')->nullable();
            $table->text('description');
            $table->text('higher_levels')->nullable();
            $table->timestamps();
            $table->index(['spell_collection_id', 'level', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('spells');
    }
};
