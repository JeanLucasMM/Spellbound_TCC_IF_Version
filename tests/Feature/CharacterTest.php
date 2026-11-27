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
        $this->actingAs($user)->post(route('characters.store'), ['name' => 'Liana', 'class_name' => 'Clérigo', 'level' => 5])->assertRedirect();
        $character = Character::where('user_id', $user->id)->firstOrFail();
        $this->get(route('dashboard'))->assertOk()->assertSee('Liana');
        $this->get(route('characters.show', $character))->assertOk();
        $this->patch(route('characters.update', $character), ['name' => 'Liana', 'class_name' => 'Clérigo', 'level' => 21])->assertSessionHasErrors('level');
        $this->patch(route('characters.update', $character), ['name' => 'Liana', 'class_name' => 'Clérigo', 'level' => 6])->assertRedirect();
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
        $data = ['name' => 'Liana', 'class_name' => 'Clérigo', 'level' => 5];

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
