<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\Spell;
use App\Models\SpellCollection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CharacterTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_manage_character(): void
    {
        $user = User::factory()->create();
        $this->withoutVite();
        $this->actingAs($user)->post(route('characters.store'), ['name' => 'Liana', 'class_name' => 'Clérigo', 'level' => 5, 'caster_type' => 'full', 'casting_ability' => 'wisdom', 'casting_score' => 16, 'spell_save_dc_bonus' => 0, 'spell_attack_bonus_extra' => 0])->assertRedirect();
        $character = Character::where('user_id', $user->id)->firstOrFail();
        $this->get(route('dashboard'))->assertOk()->assertSee('Liana');
        $this->get(route('characters.show', $character))->assertOk();
        $this->patch(route('characters.update', $character), ['name' => 'Liana', 'class_name' => 'Clérigo', 'level' => 21, 'caster_type' => 'full', 'casting_ability' => 'wisdom', 'casting_score' => 16, 'spell_save_dc_bonus' => 0, 'spell_attack_bonus_extra' => 0])->assertSessionHasErrors('level');
        $this->patch(route('characters.update', $character), ['name' => 'Liana', 'class_name' => 'Clérigo', 'level' => 6, 'caster_type' => 'full', 'casting_ability' => 'wisdom', 'casting_score' => 16, 'spell_save_dc_bonus' => 0, 'spell_attack_bonus_extra' => 0])->assertRedirect();
        $this->assertDatabaseHas('characters', ['id' => $character->id, 'level' => 6]);
        $this->delete(route('characters.destroy', $character))->assertRedirect(route('dashboard'));
        $this->assertDatabaseMissing('characters', ['id' => $character->id]);
    }

    public function test_spell_can_be_reused_without_duplication(): void
    {
        $user = User::factory()->create();
        $first = $this->character($user);
        $second = $this->character($user);
        $spell = $this->spell($user);
        $this->actingAs($user);
        foreach ([$first, $first, $second] as $character) {
            $this->post(route('characters.spells.store', $character), ['spell_id' => $spell->id])->assertRedirect();
        }
        $this->assertDatabaseCount('character_spells', 2);
        $this->assertDatabaseCount('spells', 1);
        $this->patch(route('characters.spells.update', [$first, $spell]), ['prepared' => 1])->assertRedirect();
        $this->assertDatabaseHas('character_spells', ['character_id' => $first->id, 'spell_id' => $spell->id, 'prepared' => true]);
        $this->assertDatabaseHas('character_spells', ['character_id' => $second->id, 'spell_id' => $spell->id, 'prepared' => false]);
        $this->delete(route('characters.spells.destroy', [$first, $spell]))->assertRedirect();
        $this->assertDatabaseCount('character_spells', 1);
        $this->assertDatabaseCount('spells', 1);
        $this->delete(route('characters.destroy', $second))->assertRedirect();
        $this->assertDatabaseCount('character_spells', 0);
        $this->assertDatabaseCount('spells', 1);
    }

    public function test_private_spells_and_characters_are_protected(): void
    {
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $private = $this->character($owner);
        $own = $this->character($visitor);
        $spell = $this->spell($owner);
        $this->actingAs($visitor)->get(route('characters.show', $private))->assertForbidden();
        $this->get(route('characters.edit', $private))->assertForbidden();
        $this->delete(route('characters.destroy', $private))->assertForbidden();
        $this->post(route('characters.spells.store', $own), ['spell_id' => $spell->id])->assertForbidden();
        $this->post(route('characters.spells.store', $private), ['spell_id' => $spell->id])->assertForbidden();
        $this->patch(route('characters.spells.update', [$private, $spell]), ['prepared' => 1])->assertForbidden();
        $this->assertDatabaseCount('character_spells', 0);
    }

    public function test_character_portrait_is_private_and_can_be_changed(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jP1sAAAAASUVORK5CYII=');
        $data = ['name' => 'Liana', 'class_name' => 'Clérigo', 'level' => 5, 'caster_type' => 'full', 'casting_ability' => 'wisdom', 'casting_score' => 16, 'spell_save_dc_bonus' => 0, 'spell_attack_bonus_extra' => 0];

        $this->actingAs($owner)->post(route('characters.store'), $data + [
            'image' => UploadedFile::fake()->createWithContent('portrait.png', $image),
        ])->assertRedirect();
        $character = Character::where('user_id', $owner->id)->firstOrFail();
        $original = $character->image_path;
        Storage::disk('local')->assertExists($original);
        $this->get(route('characters.image', $character))->assertOk();
        $this->actingAs($visitor)->get(route('characters.image', $character))->assertForbidden();
        $this->actingAs($owner)->patch(route('characters.update', $character), $data + [
            'image' => UploadedFile::fake()->createWithContent('new.png', $image),
        ])->assertRedirect();
        $character->refresh();
        Storage::disk('local')->assertMissing($original);
        Storage::disk('local')->assertExists($character->image_path);
        $replacement = $character->image_path;
        $this->patch(route('characters.update', $character), $data + ['remove_image' => 1])->assertRedirect();
        $this->assertNull($character->fresh()->image_path);
        Storage::disk('local')->assertMissing($replacement);
    }

    public function test_custom_class_and_spellcasting_calculations(): void
    {
        $user = User::factory()->create();
        $this->withoutVite();
        $data = [
            'name' => 'Aventureiro', 'class_name' => 'Cavaleiro das Estrelas', 'level' => 9,
            'caster_type' => 'half_up', 'casting_ability' => 'charisma', 'casting_score' => 18,
            'spell_save_dc_bonus' => 1, 'spell_attack_bonus_extra' => 2,
        ];
        $this->actingAs($user)->post(route('characters.store'), $data)->assertRedirect();
        $character = Character::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('Cavaleiro das Estrelas', $character->class_name);
        $this->assertSame(4, $character->proficiencyBonus());
        $this->assertSame(4, $character->castingModifier());
        $this->assertSame(17, $character->spellSaveDc());
        $this->assertSame(10, $character->spellAttackBonus());
        $this->get(route('characters.show', $character))->assertOk()->assertSee('Cavaleiro das Estrelas')->assertSee('+10');
        $this->patch(route('characters.update', $character), array_replace($data, ['level' => 17, 'casting_score' => 9]))->assertRedirect();
        $character->refresh();
        $this->assertSame(6, $character->proficiencyBonus());
        $this->assertSame(-1, $character->castingModifier());
        $this->assertSame(14, $character->spellSaveDc());
        $this->assertSame(7, $character->spellAttackBonus());
        $this->patch(route('characters.update', $character), array_replace($data, ['casting_score' => 31]))->assertSessionHasErrors('casting_score');
        $this->patch(route('characters.update', $character), array_replace($data, ['caster_type' => 'invalid']))->assertSessionHasErrors('caster_type');
    }

    public function test_catalog_prefers_2024_and_preserves_selected_sources(): void
    {
        $user = User::factory()->create();
        $character = $this->character($user);
        $homebrew = $this->spell($user);
        $data = $homebrew->only(['name', 'level', 'school', 'casting_time', 'range', 'duration', 'description']);
        $old = SpellCollection::create(['name' => 'PHB', 'type' => 'official', 'source_code' => 'PHB']);
        $new = SpellCollection::create(['name' => 'XPHB', 'type' => 'official', 'source_code' => 'XPHB']);
        $legacy = $old->spells()->create($data + ['class_lists' => ['wizard']]);
        $modern = $new->spells()->create($data + ['class_lists' => ['wizard']]);
        $private = $this->spell(User::factory()->create());
        $url = route('characters.show', $character);
        $this->withoutVite()->actingAs($user);

        $this->get($url)->assertOk()->assertViewHas('available', fn ($rows) => $rows->getCollection()->pluck('id')->sort()->values()->all() === collect([$homebrew->id, $modern->id])->sort()->values()->all());
        $this->get($url.'?'.http_build_query(['catalog' => 1, 'sources_set' => 1, 'sources' => [$old->id, $private->spell_collection_id]]))
            ->assertOk()->assertViewHas('available', fn ($rows) => $rows->getCollection()->pluck('id')->all() === [$legacy->id]);
        $this->get($url)->assertOk()->assertViewHas('activeSources', [$old->id]);
        $this->get($url.'?'.http_build_query(['catalog' => 1, 'sources_set' => 1, 'sources' => [$old->id, $new->id], 'all_versions' => 1]))
            ->assertOk()->assertViewHas('available', fn ($rows) => $rows->total() === 2);
        $this->get($url.'?catalog=1&sources_set=1')->assertOk()->assertViewHas('available', fn ($rows) => $rows->total() === 0);
        $this->assertDatabaseCount('spells', 4);
    }

    public function test_spell_personalization_is_private_and_independent(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $character = $this->character($owner);
        $second = $this->character($owner);
        $spell = $this->spell($owner);
        $character->spells()->attach($spell->id);
        $second->spells()->attach($spell->id);
        $this->actingAs($owner)->patchJson(route('characters.spells.notes', [$character, $spell]), ['personal_notes' => '<b>Nota</b>'])->assertOk();
        $this->assertSame('<b>Nota</b>', $character->spells()->first()->pivot->personal_notes);
        $this->assertNull($second->spells()->first()->pivot->personal_notes);
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jP1sAAAAASUVORK5CYII=');
        $this->post(route('characters.spells.image.store', [$character, $spell]), ['image' => UploadedFile::fake()->createWithContent('spell.png', $image)], ['Accept' => 'application/json'])->assertOk();
        $path = $character->spells()->first()->pivot->image_path;
        Storage::disk('local')->assertExists($path);
        $this->get(route('characters.spells.image', [$character, $spell]))->assertOk();
        $this->actingAs($other)->get(route('characters.spells.image', [$character, $spell]))->assertForbidden();
        $this->patchJson(route('characters.spells.notes', [$character, $spell]), ['personal_notes' => 'Alterada'])->assertForbidden();
        $this->actingAs($owner)->deleteJson(route('characters.spells.image.destroy', [$character, $spell]))->assertOk();
        Storage::disk('local')->assertMissing($path);
        $this->assertNull($character->spells()->first()->pivot->image_path);
    }

    public function test_grimoire_fragment_and_json_actions(): void
    {
        $user = User::factory()->create();
        $character = $this->character($user);
        $spell = $this->spell($user);
        $this->withoutVite()->actingAs($user);
        $this->postJson(route('characters.spells.store', $character), ['spell_id' => $spell->id])->assertOk();
        $this->patchJson(route('characters.spells.update', [$character, $spell]), ['prepared' => 1])->assertOk();
        $this->get(route('characters.show', ['character' => $character, 'spell' => $spell->id]), ['X-Grimoire-Fragment' => '1'])
            ->assertOk()->assertSee('id="spell-detail"', false)->assertSee('id="spell-cast"', false)->assertDontSee('<!DOCTYPE html>', false);
        $this->postJson(route('characters.rest', $character), ['type' => 'long'])->assertOk();
        $this->deleteJson(route('characters.spells.destroy', [$character, $spell]))->assertOk();
    }

    public function test_custom_character_uses_selected_spell_list(): void
    {
        $user = User::factory()->create();
        $character = $this->character($user);
        $character->update(['class_name' => 'Cavaleiro das Estrelas', 'spell_lists' => ['cleric']]);
        $homebrew = $this->spell($user);
        $book = SpellCollection::create(['name' => 'XPHB', 'type' => 'official', 'source_code' => 'XPHB']);
        $data = $homebrew->only(['level', 'school', 'casting_time', 'range', 'duration', 'description']);
        $cleric = $book->spells()->create($data + ['name' => 'Magia divina', 'class_lists' => ['cleric']]);
        $wizard = $book->spells()->create($data + ['name' => 'Magia arcana', 'class_lists' => ['wizard']]);
        $this->withoutVite()->actingAs($user);
        $url = route('characters.show', $character);
        $this->get($url)->assertOk()->assertViewHas('available', fn ($rows) => $rows->pluck('id')->sort()->values()->all() === collect([$homebrew->id, $cleric->id])->sort()->values()->all());
        $this->postJson(route('characters.spells.store', $character), ['spell_id' => $wizard->id])->assertUnprocessable();
        $this->postJson(route('characters.spells.store', $character), ['spell_id' => $cleric->id])->assertOk();
        $character->update(['spell_lists' => ['wizard']]);
        $this->get($url)->assertOk()->assertViewHas('available', fn ($rows) => $rows->pluck('id')->sort()->values()->all() === collect([$homebrew->id, $wizard->id])->sort()->values()->all());
        $this->assertTrue($character->spells()->whereKey($cleric->id)->exists());
    }

    public function test_multiple_spell_lists_are_combined_and_validated(): void
    {
        $user = User::factory()->create();
        $character = $this->character($user);
        $homebrew = $this->spell($user);
        $book = SpellCollection::create(['name' => 'XPHB', 'type' => 'official', 'source_code' => 'XPHB']);
        $data = $homebrew->only(['level', 'school', 'casting_time', 'range', 'duration', 'description']);
        $cleric = $book->spells()->create($data + ['name' => 'Divina', 'class_lists' => ['cleric']]);
        $wizard = $book->spells()->create($data + ['name' => 'Arcana', 'class_lists' => ['wizard']]);
        $both = $book->spells()->create($data + ['name' => 'Comum', 'class_lists' => ['cleric', 'wizard']]);
        $other = $book->spells()->create($data + ['name' => 'Natural', 'class_lists' => ['druid']]);
        $this->withoutVite()->actingAs($user);
        $form = ['name' => 'Personagem', 'class_name' => 'Cavaleiro das Estrelas', 'level' => 3, 'caster_type' => 'full', 'casting_ability' => 'intelligence', 'casting_score' => 10, 'spell_save_dc_bonus' => 0, 'spell_attack_bonus_extra' => 0, 'spell_list_mode' => 'selected'];
        $this->patch(route('characters.update', $character), $form + ['spell_lists' => ['cleric', 'wizard']])->assertRedirect(route('characters.show', $character));
        $this->assertSame(['cleric', 'wizard'], $character->fresh()->spell_lists);
        $url = route('characters.show', $character);
        $expected = collect([$homebrew->id, $cleric->id, $wizard->id, $both->id])->sort()->values()->all();
        $this->get($url)->assertOk()->assertViewHas('available', fn ($rows) => $rows->pluck('id')->sort()->values()->all() === $expected);
        $this->postJson(route('characters.spells.store', $character), ['spell_id' => $other->id])->assertUnprocessable();
        $this->postJson(route('characters.spells.store', $character), ['spell_id' => $both->id])->assertOk();
        $this->patch(route('characters.update', $character), $form + ['spell_lists' => ['invalid']])->assertSessionHasErrors('spell_lists.0');
        $this->assertSame(['cleric', 'wizard'], $character->fresh()->spell_lists);
        $this->patch(route('characters.update', $character), $form)->assertRedirect();
        $this->assertSame([], $character->fresh()->spell_lists);
        $this->get($url)->assertOk()->assertViewHas('available', fn ($rows) => $rows->pluck('id')->all() === [$homebrew->id]);
        $this->assertTrue($character->spells()->whereKey($both->id)->exists());
    }

    private function character(User $user): Character
    {
        return Character::create(['user_id' => $user->id, 'name' => 'Personagem', 'class_name' => 'Mago', 'level' => 3]);
    }

    private function spell(User $user): Spell
    {
        $collection = SpellCollection::create(['user_id' => $user->id, 'name' => 'Teste', 'type' => 'homebrew']);
        return $collection->spells()->create(['name' => 'Feitiço de teste', 'level' => 1, 'school' => 'Evocação', 'casting_time' => '1 ação', 'range' => 'Toque', 'duration' => 'Instantânea', 'description' => 'Teste de vínculo.']);
    }
}
