<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->string('caster_type', 20)->default('full');
            $table->string('casting_ability', 20)->default('intelligence');
            $table->unsignedTinyInteger('casting_score')->default(10);
            $table->tinyInteger('spell_save_dc_bonus')->default(0);
            $table->tinyInteger('spell_attack_bonus_extra')->default(0);
        });

        DB::table('characters')->whereIn('class_name', ['Bardo', 'Feiticeiro'])->update(['casting_ability' => 'charisma']);
        DB::table('characters')->whereIn('class_name', ['Clérigo', 'Druida'])->update(['casting_ability' => 'wisdom']);
        DB::table('characters')->where('class_name', 'Paladino')->update(['caster_type' => 'half_up', 'casting_ability' => 'charisma']);
        DB::table('characters')->where('class_name', 'Patrulheiro')->update(['caster_type' => 'half_up', 'casting_ability' => 'wisdom']);
        DB::table('characters')->where('class_name', 'Bruxo')->update(['caster_type' => 'pact', 'casting_ability' => 'charisma']);
        DB::table('characters')->whereIn('class_name', ['Cavaleiro Arcano', 'Trapaceiro Arcano'])->update(['caster_type' => 'third']);
    }

    public function down(): void
    {
        Schema::table('characters', function (Blueprint $table) {
            $table->dropColumn(['caster_type', 'casting_ability', 'casting_score', 'spell_save_dc_bonus', 'spell_attack_bonus_extra']);
        });
    }
};
