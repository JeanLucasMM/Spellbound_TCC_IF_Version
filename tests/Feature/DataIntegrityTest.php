<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\Spell;
use App\Models\SpellCollection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_removing_spell_clears_only_its_own_personalization_and_loadouts(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $character = $this->character($owner);
        $other = $this->character($owner);
        $spell = $this->spell();
        $remaining = $this->spell();
        $this->link($character, $spell, 'spell-images/first.png');
        $this->link($other, $spell, 'spell-images/second.png');
        $character->spells()->attach($remaining->id);
        $character->concentration_spell_id = $spell->id;
        $character->save();
        $loadout = $character->loadouts()->create(['name' => 'Combate', 'spell_ids' => [(string) $spell->id, $remaining->id]]);
        $otherLoadout = $other->loadouts()->create(['name' => 'Combate', 'spell_ids' => [$spell->id]]);
        $url = route('characters.spells.destroy', [$character, $spell]);

        $this->actingAs($visitor)->deleteJson($url)->assertForbidden();
        Storage::disk('local')->assertExists('spell-images/first.png');
        $this->actingAs($owner)->deleteJson($url)->assertOk();
        $this->assertNull($character->fresh()->concentration_spell_id);
        $this->assertSame([$remaining->id], $loadout->fresh()->spell_ids);
        $this->assertSame([$spell->id], $otherLoadout->fresh()->spell_ids);
        $this->assertFalse($character->spells()->whereKey($spell->id)->exists());
        $this->assertTrue($other->spells()->whereKey($spell->id)->exists());
        Storage::disk('local')->assertMissing('spell-images/first.png');
        Storage::disk('local')->assertExists('spell-images/second.png');
        $this->assertDatabaseHas('spells', ['id' => $spell->id]);
    }

    public function test_deleting_homebrew_removes_images_and_references_from_all_linked_characters(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $spell = $this->spell($owner);
        $first = $this->character($owner);
        $second = $this->character($owner);
        $other = $this->spell();
        $first->spells()->attach($other->id);
        $loadout = $first->loadouts()->create(['name' => 'Exploração', 'spell_ids' => [$spell->id, $other->id]]);
        $this->link($first, $spell, 'spell-images/first.png');
        $this->link($second, $spell, 'spell-images/second.png');
        $first->concentration_spell_id = $spell->id;
        $first->save();

        $url = route('spells.destroy', $spell);
        $this->actingAs($visitor)->delete($url)->assertForbidden();
        Storage::disk('local')->assertExists('spell-images/first.png');
        $this->actingAs($owner)->delete($url)->assertRedirect();
        $this->assertDatabaseMissing('spells', ['id' => $spell->id]);
        $this->assertDatabaseMissing('character_spells', ['spell_id' => $spell->id]);
        $this->assertNull($first->fresh()->concentration_spell_id);
        $this->assertSame([$other->id], $loadout->fresh()->spell_ids);
        Storage::disk('local')->assertMissing(['spell-images/first.png', 'spell-images/second.png']);
    }

    public function test_editing_homebrew_as_cantrip_removes_incompatible_resources(): void
    {
        $owner = User::factory()->create();
        $spell = $this->spell($owner);
        $character = $this->character($owner);
        $character->spells()->attach($spell->id, ['prepared' => true, 'always_prepared' => true, 'cast_without_slot' => true, 'free_casts_max' => 3, 'free_casts_current' => 2]);
        $character->concentration_spell_id = $spell->id;
        $character->save();
        $loadout = $character->loadouts()->create(['name' => 'Combate', 'spell_ids' => [$spell->id]]);
        $this->actingAs($owner)->patch(route('spells.update', $spell), array_replace($spell->only(['spell_collection_id', 'name', 'school', 'casting_time', 'range', 'duration', 'description']), ['level' => 0, 'concentration' => false]))->assertRedirect();
        $this->assertNull($character->fresh()->concentration_spell_id);
        $this->assertSame([], $loadout->fresh()->spell_ids);
        $this->assertDatabaseHas('character_spells', ['character_id' => $character->id, 'spell_id' => $spell->id, 'prepared' => false, 'always_prepared' => false, 'cast_without_slot' => false, 'free_casts_max' => 0, 'free_casts_current' => 0]);
    }

    public function test_deleting_character_removes_its_files_but_not_shared_spell(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $character = $this->character($owner, 'characters/portrait.png');
        $spell = $this->spell();
        $this->link($character, $spell, 'spell-images/first.png');
        $character->syncSpellSlots();
        $character->loadouts()->create(['name' => 'Combate', 'spell_ids' => [$spell->id]]);
        $this->actingAs($owner)->delete(route('characters.destroy', $character))->assertRedirect(route('dashboard'));
        $this->assertDatabaseMissing('characters', ['id' => $character->id]);
        $this->assertDatabaseMissing('character_spells', ['character_id' => $character->id]);
        $this->assertDatabaseMissing('character_spell_slots', ['character_id' => $character->id]);
        $this->assertDatabaseMissing('spell_loadouts', ['character_id' => $character->id]);
        $this->assertDatabaseHas('spells', ['id' => $spell->id]);
        Storage::disk('local')->assertMissing(['characters/portrait.png', 'spell-images/first.png']);
    }

    public function test_deleting_account_removes_only_its_own_data_and_images(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $character = $this->character($owner, 'characters/first.png');
        $other = $this->character($visitor, 'characters/second.png');
        $official = $this->spell();
        $homebrew = $this->spell($owner);
        $this->link($character, $official, 'spell-images/first.png');
        $this->link($other, $official, 'spell-images/second.png');
        $this->link($character, $homebrew, 'spell-images/homebrew.png');
        $this->actingAs($owner)->delete(route('profile.destroy'), ['password' => 'wrong'])->assertSessionHasErrorsIn('userDeletion', 'password');
        Storage::disk('local')->assertExists('characters/first.png');
        $this->delete(route('profile.destroy'), ['password' => 'password'])->assertRedirect('/');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $owner->id]);
        $this->assertDatabaseMissing('characters', ['id' => $character->id]);
        $this->assertDatabaseMissing('spells', ['id' => $homebrew->id]);
        $this->assertDatabaseHas('spells', ['id' => $official->id]);
        $this->assertDatabaseHas('characters', ['id' => $other->id]);
        Storage::disk('local')->assertMissing(['characters/first.png', 'spell-images/first.png', 'spell-images/homebrew.png']);
        Storage::disk('local')->assertExists(['characters/second.png', 'spell-images/second.png']);
    }

    private function character(User $owner, ?string $path = null): Character
    {
        if ($path) Storage::disk('local')->put($path, 'portrait');
        return Character::create(['user_id' => $owner->id, 'name' => 'Personagem', 'class_name' => 'Mago', 'level' => 3, 'image_path' => $path]);
    }

    private function spell(?User $owner = null): Spell
    {
        $collection = SpellCollection::firstOrCreate(['user_id' => $owner?->id, 'type' => $owner ? 'homebrew' : 'official', 'name' => $owner ? 'Homebrew' : 'Oficial']);
        return $collection->spells()->create(['name' => 'Magia '.uniqid(), 'level' => 1, 'school' => 'Evocação', 'casting_time' => '1 ação', 'range' => 'Toque', 'duration' => '1 minuto', 'description' => 'Teste.', 'concentration' => true]);
    }

    private function link(Character $character, Spell $spell, string $path): void
    {
        Storage::disk('local')->put($path, 'image');
        $character->spells()->attach($spell->id, ['image_path' => $path]);
    }
}
