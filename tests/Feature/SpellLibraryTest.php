<?php

namespace Tests\Feature;

use App\Models\Spell;
use App\Models\SpellCollection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SpellLibraryTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_library(): void
    {
        $this->get(route('spells.index'))->assertRedirect(route('login'));
    }

    public function test_user_can_create_edit_and_delete_homebrew_spells(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post(route('spell-collections.store'), ['name' => 'Campanha do Jean'])->assertRedirect();
        $collection = SpellCollection::where('user_id', $user->id)->firstOrFail();
        $this->assertSame('homebrew', $collection->type);

        $data = $this->spellData($collection);
        $this->post(route('spells.store'), $data)->assertRedirect();
        $spell = $collection->spells()->firstOrFail();
        $this->assertDatabaseHas('spells', ['id' => $spell->id, 'name' => 'Luz de teste']);

        $this->patch(route('spells.update', $spell), array_replace($data, ['name' => 'Luz revisada']))->assertRedirect();
        $this->assertDatabaseHas('spells', ['id' => $spell->id, 'name' => 'Luz revisada']);

        $this->delete(route('spell-collections.destroy', $collection))->assertSessionHasErrors('collection');
        $this->delete(route('spells.destroy', $spell))->assertRedirect();
        $this->assertDatabaseMissing('spells', ['id' => $spell->id]);
        $this->delete(route('spell-collections.destroy', $collection))->assertRedirect();
        $this->assertDatabaseMissing('spell_collections', ['id' => $collection->id]);
    }

    public function test_other_users_cannot_access_or_modify_private_content(): void
    {
        $owner = User::factory()->create();
        $visitor = User::factory()->create();
        $collection = SpellCollection::create(['user_id' => $owner->id, 'name' => 'Coleção privada', 'type' => 'homebrew']);
        $spell = Spell::create($this->spellData($collection));

        $this->withoutVite();
        $this->actingAs($visitor)->get(route('spells.index'))->assertOk()->assertDontSee('Coleção privada');
        $this->get(route('spells.index', ['collection' => $collection->id]))->assertNotFound();
        $this->get(route('spells.edit', $spell))->assertForbidden();
        $this->patch(route('spells.update', $spell), $this->spellData($collection))->assertForbidden();
        $this->delete(route('spells.destroy', $spell))->assertForbidden();
        $this->patch(route('spell-collections.update', $collection), ['name' => 'Outro'])->assertForbidden();
        $this->post(route('spells.store'), $this->spellData($collection))->assertSessionHasErrors('spell_collection_id');
    }

    public function test_official_collection_is_read_only(): void
    {
        $collection = SpellCollection::create(['name' => 'Fonte de teste', 'type' => 'official']);
        $spell = Spell::create($this->spellData($collection));
        $this->withoutVite();
        $this->actingAs(User::factory()->create())->get(route('spells.index', ['collection' => $collection->id]))->assertOk()->assertSee('Luz de teste');
        $this->get(route('spells.edit', $spell))->assertForbidden();
        $this->delete(route('spell-collections.destroy', $collection))->assertForbidden();
        $this->post(route('spells.store'), $this->spellData($collection))->assertSessionHasErrors('spell_collection_id');
    }

    private function spellData(SpellCollection $collection): array
    {
        return [
            'spell_collection_id' => $collection->id,
            'name' => 'Luz de teste',
            'level' => 0,
            'school' => 'Evocação',
            'casting_time' => '1 ação',
            'range' => 'Toque',
            'duration' => '1 minuto',
            'description' => 'Feitiço criado para teste automatizado.',
        ];
    }
}
