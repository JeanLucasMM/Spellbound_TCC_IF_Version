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

    public function test_creation_is_available_only_inside_an_owned_homebrew_collection(): void
    {
        $user = User::factory()->create();
        $owned = SpellCollection::create(['user_id' => $user->id, 'name' => 'Minhas magias', 'type' => 'homebrew']);
        $other = SpellCollection::create(['user_id' => User::factory()->create()->id, 'name' => 'Outra coleção', 'type' => 'homebrew']);
        $official = SpellCollection::create(['name' => 'Livro oficial', 'type' => 'official']);
        $this->withoutVite();
        $this->actingAs($user)->get(route('spells.create'))->assertForbidden();
        $this->get(route('spells.create', ['collection' => $other->id]))->assertNotFound();
        $this->get(route('spells.create', ['collection' => $official->id]))->assertNotFound();
        $this->get(route('spells.create', ['collection' => $owned->id]))->assertOk()->assertSee('Novo feitiço')->assertSee('Minhas magias');
        $this->get(route('spells.index', ['collection' => $official->id]))->assertOk()->assertDontSee('+ Novo feitiço');
        $this->get(route('spells.index', ['collection' => $owned->id]))->assertOk()->assertSee('+ Novo feitiço');
        $data = $this->spellData($owned);
        unset($data['spell_collection_id']);
        $this->post(route('spells.store'), $data)->assertSessionHasErrors('spell_collection_id');
        $this->assertDatabaseCount('spells', 0);
    }

    public function test_homebrew_editor_persists_components_lists_and_upcasting(): void
    {
        $user = User::factory()->create();
        $collection = SpellCollection::create(['user_id' => $user->id, 'name' => 'Minhas magias', 'type' => 'homebrew']);
        $data = array_replace($this->spellData($collection), [
            'level' => 2, 'components_set' => 1, 'component_codes' => ['M', 'V', 'S'],
            'materials' => 'Uma pérola', 'class_lists_set' => 1, 'class_lists' => ['cleric', 'wizard'],
            'higher_levels' => 'Aumenta em 1d6 por círculo.', 'concentration' => 1, 'ritual' => 1,
        ]);
        $this->actingAs($user)->post(route('spells.store'), $data)->assertRedirect();
        $spell = $collection->spells()->firstOrFail();
        $this->assertSame('V, S, M', $spell->components);
        $this->assertSame('Uma pérola', $spell->materials);
        $this->assertSame(['cleric', 'wizard'], $spell->class_lists);
        $this->assertSame('Aumenta em 1d6 por círculo.', $spell->higher_levels);
        $this->assertTrue($spell->concentration);
        $this->assertTrue($spell->ritual);
        $this->patch(route('spells.update', $spell), array_replace($data, [
            'component_codes' => ['V'], 'class_lists' => [], 'concentration' => 0, 'ritual' => 0,
        ]))->assertRedirect();
        $spell->refresh();
        $this->assertSame('V', $spell->components);
        $this->assertNull($spell->materials);
        $this->assertNull($spell->class_lists);
        $this->assertFalse($spell->concentration);
        $this->assertFalse($spell->ritual);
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
