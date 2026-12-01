<?php

namespace Tests\Feature;

use App\Models\Character;
use App\Models\Spell;
use App\Models\SpellCollection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CharacterCastingTest extends TestCase
{
    use RefreshDatabase;

    public function test_progression_and_manual_adjustment(): void
    {
        $user = User::factory()->create();
        $character = $this->character($user, 'full', 5);
        $first = $character->spellSlots()->where('level', 1)->firstOrFail();
        $this->assertSame(4, $first->maximum);
        $this->assertSame(2, $character->spellSlots()->where('level', 3)->firstOrFail()->maximum);
        $this->actingAs($user)->patch(route('characters.slots.update', $character), ['slot_id' => $first->id, 'current' => 1])->assertRedirect();
        $character->syncSpellSlots();
        $this->assertSame(1, $first->fresh()->current);
        $this->patch(route('characters.slots.update', $character), ['slot_id' => $first->id, 'current' => 5])->assertSessionHasErrors('current');
        $this->post(route('characters.rest', $character), ['type' => 'short'])->assertRedirect();
        $this->assertSame(1, $first->fresh()->current);
        $this->post(route('characters.rest', $character), ['type' => 'long'])->assertRedirect();
        $this->assertSame(4, $first->fresh()->current);
    }

    public function test_pact_and_upcasting(): void
    {
        $user = User::factory()->create();
        $character = $this->character($user, 'pact', 11);
        $slot = $character->spellSlots()->sole();
        $this->assertSame('pact', $slot->type);
        $this->assertSame(5, $slot->level);
        $this->assertSame(3, $slot->maximum);
        $spell = $this->spell($user, 1);
        $character->spells()->attach($spell->id, ['prepared' => true]);
        $this->actingAs($user)->post(route('characters.spells.cast', [$character, $spell]), ['resource' => 'slot', 'slot_id' => $slot->id])->assertRedirect();
        $this->assertSame(2, $slot->fresh()->current);
        $this->post(route('characters.rest', $character), ['type' => 'short'])->assertRedirect();
        $this->assertSame(3, $slot->fresh()->current);
    }

    public function test_invalid_casts_do_not_consume_resources(): void
    {
        $user = User::factory()->create();
        $character = $this->character($user, 'full', 3);
        $slot = $character->spellSlots()->where('level', 1)->firstOrFail();
        $spell = $this->spell($user, 2);
        $character->spells()->attach($spell->id, ['prepared' => false]);
        $this->actingAs($user)->post(route('characters.spells.cast', [$character, $spell]), ['resource' => 'slot', 'slot_id' => $slot->id])->assertSessionHasErrors('spell');
        $character->spells()->updateExistingPivot($spell->id, ['prepared' => true]);
        $this->post(route('characters.spells.cast', [$character, $spell]), ['resource' => 'slot', 'slot_id' => $slot->id])->assertSessionHasErrors('slot');
        $this->assertSame(4, $slot->fresh()->current);
    }

    public function test_concentration_requires_confirmation(): void
    {
        $user = User::factory()->create();
        $character = $this->character($user, 'full', 3);
        $slot = $character->spellSlots()->where('level', 1)->firstOrFail();
        $first = $this->spell($user, 1, true);
        $second = $this->spell($user, 1, true);
        $character->spells()->attach([$first->id => ['prepared' => true], $second->id => ['prepared' => true]]);
        $this->actingAs($user)->post(route('characters.spells.cast', [$character, $first]), ['resource' => 'slot', 'slot_id' => $slot->id])->assertRedirect();
        $this->assertEquals($first->id, $character->fresh()->concentration_spell_id);
        $this->post(route('characters.spells.cast', [$character, $second]), ['resource' => 'slot', 'slot_id' => $slot->id])->assertSessionHasErrors('concentration');
        $this->assertSame(3, $slot->fresh()->current);
        $this->assertEquals($first->id, $character->fresh()->concentration_spell_id);
        $this->post(route('characters.spells.cast', [$character, $second]), ['resource' => 'slot', 'slot_id' => $slot->id, 'replace_concentration' => 1])->assertRedirect();
        $this->assertEquals($second->id, $character->fresh()->concentration_spell_id);
        $this->assertSame(2, $slot->fresh()->current);
        $this->delete(route('characters.concentration.destroy', $character))->assertRedirect();
        $this->assertNull($character->fresh()->concentration_spell_id);
        $this->assertSame(2, $slot->fresh()->current);
    }

    public function test_cantrips_and_rituals_do_not_spend_slots(): void
    {
        $user = User::factory()->create();
        $character = $this->character($user, 'full', 1);
        $cantrip = $this->spell($user, 0);
        $ritual = $this->spell($user, 1, false, true);
        $character->spells()->attach([$cantrip->id, $ritual->id]);
        $this->actingAs($user)->post(route('characters.spells.cast', [$character, $cantrip]), ['resource' => 'cantrip'])->assertRedirect();
        $this->post(route('characters.spells.cast', [$character, $ritual]), ['resource' => 'ritual'])->assertRedirect();
        $this->assertSame(2, $character->spellSlots()->sole()->current);
    }

    public function test_custom_progression_and_authorization(): void
    {
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $character = $this->character($owner, 'custom', 3);
        $maximum = array_fill(1, 9, 0);
        $maximum[1] = 5;
        $this->actingAs($owner)->patch(route('characters.slots.configure', $character), ['maximum' => $maximum])->assertRedirect();
        $slot = $character->spellSlots()->sole();
        $this->assertSame(5, $slot->current);
        $this->actingAs($visitor)->patch(route('characters.slots.update', $character), ['slot_id' => $slot->id, 'current' => 0])->assertForbidden();
        $this->post(route('characters.rest', $character), ['type' => 'long'])->assertForbidden();
        $this->assertSame(5, $slot->fresh()->current);
    }

    public function test_concentration_is_maintained_until_ended_by_owner(): void
    {
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $character = $this->character($owner, 'full', 5);
        $spell = $this->spell($owner, 0, true);
        $other = $this->spell($owner, 0);
        $character->spells()->attach([$spell->id, $other->id]);
        $this->actingAs($owner)->postJson(route('characters.spells.cast', [$character, $spell]), ['resource' => 'cantrip'])->assertOk();
        $this->assertEquals($spell->id, $character->fresh()->concentration_spell_id);
        $this->postJson(route('characters.spells.cast', [$character, $other]), ['resource' => 'cantrip'])->assertOk();
        $this->assertEquals($spell->id, $character->fresh()->concentration_spell_id);
        $url = route('characters.concentration.destroy', $character);
        $this->actingAs($visitor)->deleteJson($url)->assertForbidden();
        $this->assertEquals($spell->id, $character->fresh()->concentration_spell_id);
        $this->actingAs($owner)->deleteJson($url)->assertOk()->assertJson(['message' => 'Concentração encerrada.']);
        $this->assertNull($character->fresh()->concentration_spell_id);
        $this->deleteJson($url)->assertOk();
        $this->assertNull($character->fresh()->concentration_spell_id);
    }

    public function test_free_casts_recovery_and_always_prepared(): void
    {
        $user = User::factory()->create();
        $character = $this->character($user, 'full', 3);
        $spell = $this->spell($user, 1);
        $character->spells()->attach($spell->id);
        $url = route('characters.spells.resources', [$character, $spell]);
        $data = ['always_prepared' => true, 'cast_without_slot' => false, 'free_casts_max' => 2, 'free_casts_current' => 2, 'free_casts_recovery' => 'short_rest'];
        $this->actingAs($user)->patchJson($url, $data)->assertOk();
        $this->patchJson(route('characters.spells.update', [$character, $spell]), ['prepared' => false])->assertUnprocessable();
        $cast = route('characters.spells.cast', [$character, $spell]);
        $this->postJson($cast, ['resource' => 'free'])->assertOk();
        $this->postJson($cast, ['resource' => 'free'])->assertOk();
        $this->postJson($cast, ['resource' => 'free'])->assertUnprocessable();
        $this->postJson($cast, ['resource' => 'none'])->assertUnprocessable();
        $this->assertEquals(0, $character->spells()->first()->pivot->free_casts_current);
        $this->assertEquals(4, $character->spellSlots()->where('level', 1)->first()->current);
        $this->postJson(route('characters.rest', $character), ['type' => 'short'])->assertOk();
        $this->assertEquals(2, $character->spells()->first()->pivot->free_casts_current);
        $this->patchJson($url, array_replace($data, ['free_casts_current' => 3]))->assertUnprocessable();
    }

    public function test_loadouts_preserve_cantrips_and_always_prepared(): void
    {
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $character = $this->character($owner, 'full', 5);
        $first = $this->spell($owner, 1);
        $second = $this->spell($owner, 1);
        $always = $this->spell($owner, 1);
        $cantrip = $this->spell($owner, 0);
        $character->spells()->attach([
            $first->id => ['prepared' => true, 'always_prepared' => false],
            $second->id => ['prepared' => false, 'always_prepared' => false],
            $always->id => ['prepared' => true, 'always_prepared' => true],
            $cantrip->id => ['prepared' => false, 'always_prepared' => false],
        ]);
        $this->actingAs($owner)->postJson(route('characters.loadouts.store', $character), ['name' => 'Exploração', 'spell_ids' => [$second->id]])->assertOk();
        $loadout = $character->loadouts()->sole();
        $url = route('characters.loadouts.apply', [$character, $loadout]);
        $this->actingAs($visitor)->postJson($url)->assertForbidden();
        $this->actingAs($owner)->postJson($url)->assertOk();
        $this->assertFalse((bool) $character->spells()->find($first->id)->pivot->prepared);
        $this->assertTrue((bool) $character->spells()->find($second->id)->pivot->prepared);
        $this->assertTrue((bool) $character->spells()->find($always->id)->pivot->prepared);
        $this->assertFalse((bool) $character->spells()->find($cantrip->id)->pivot->prepared);
        $this->patchJson(route('characters.loadouts.update', [$character, $loadout]), ['name' => 'Combate', 'spell_ids' => [$first->id]])->assertOk();
        $this->assertEquals('Combate', $loadout->fresh()->name);
        $this->deleteJson(route('characters.loadouts.destroy', [$character, $loadout]))->assertOk();
        $this->assertEquals(0, $character->loadouts()->count());
    }

    private function character(User $user, string $type, int $level): Character
    {
        $character = Character::create(['user_id' => $user->id, 'name' => 'Personagem', 'class_name' => 'Mago', 'level' => $level, 'caster_type' => $type]);
        $character->syncSpellSlots();
        return $character;
    }

    private function spell(User $user, int $level, bool $concentration = false, bool $ritual = false): Spell
    {
        $collection = SpellCollection::firstOrCreate(['user_id' => $user->id, 'name' => 'Teste', 'type' => 'homebrew']);
        return $collection->spells()->create(['name' => 'Feitiço '.uniqid(), 'level' => $level, 'school' => 'Evocação', 'casting_time' => '1 ação', 'range' => 'Toque', 'duration' => '1 minuto', 'description' => 'Teste.', 'concentration' => $concentration, 'ritual' => $ritual]);
    }
}
