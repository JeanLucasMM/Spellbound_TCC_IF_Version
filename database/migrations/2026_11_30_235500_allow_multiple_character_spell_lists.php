<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('characters', fn (Blueprint $table) => $table->json('spell_lists')->nullable());

        DB::table('characters')->whereNotNull('spell_list')->select('id', 'spell_list')->chunkById(200, function ($characters) {
            foreach ($characters as $character) {
                $lists = $character->spell_list === 'none' ? [] : [$character->spell_list];
                DB::table('characters')->where('id', $character->id)->update(['spell_lists' => json_encode($lists, JSON_THROW_ON_ERROR)]);
            }
        });

        Schema::table('characters', fn (Blueprint $table) => $table->dropColumn('spell_list'));
    }

    public function down(): void
    {
        Schema::table('characters', fn (Blueprint $table) => $table->string('spell_list', 40)->nullable());

        DB::table('characters')->whereNotNull('spell_lists')->select('id', 'spell_lists')->chunkById(200, function ($characters) {
            foreach ($characters as $character) {
                $lists = json_decode($character->spell_lists, true, 512, JSON_THROW_ON_ERROR);
                DB::table('characters')->where('id', $character->id)->update(['spell_list' => $lists[0] ?? 'none']);
            }
        });

        Schema::table('characters', fn (Blueprint $table) => $table->dropColumn('spell_lists'));
    }
};
