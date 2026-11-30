<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('character_spells', function (Blueprint $table) {
            $table->text('personal_notes')->nullable();
            $table->string('image_path')->nullable();
        });
    }
    public function down(): void
    {
        Schema::table('character_spells', function (Blueprint $table) {
            $table->dropColumn(['personal_notes', 'image_path']);
        });
    }
};
