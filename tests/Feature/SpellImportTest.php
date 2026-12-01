<?php

namespace Tests\Feature;

use App\Models\Spell;
use App\Models\SpellCollection;
use App\Services\Spells\FiveEToolsSpellNormalizer;
use App\Services\Spells\SpellStructuredContentRenderer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SpellImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_is_idempotent_and_separates_sources(): void
    {
        $base = 'https://example.test/spells';
        config(['spells.fiveetools.index_url' => $base.'/index.json', 'spells.fiveetools.base_url' => $base]);
        Http::preventStrayRequests();
        Http::fake([
            $base.'/index.json' => Http::response(['XPHB' => 'spells-xphb.json', 'TEST' => 'spells-test.json']),
            $base.'/spells-xphb.json' => Http::response(['spell' => [$this->record('XPHB'), array_replace($this->record('XPHB'), ['name' => 'Restrito', 'srd52' => false])]]),
            $base.'/spells-test.json' => Http::response(['spell' => [$this->record('TEST')]]),
        ]);
        $this->artisan('spells:import', ['--source' => ['XPHB', 'TEST']])->assertSuccessful();
        $id = Spell::where('external_key', 'xphb|teste')->firstOrFail()->id;
        $this->artisan('spells:import', ['--source' => ['XPHB', 'TEST']])->assertSuccessful();
        $this->assertDatabaseCount('spells', 2);
        $this->assertDatabaseCount('spell_collections', 2);
        $this->assertDatabaseHas('spells', ['id' => $id, 'external_key' => 'xphb|teste']);
        $this->assertDatabaseMissing('spells', ['name' => 'Restrito']);
        $this->assertSame('official', SpellCollection::where('source_code', 'XPHB')->firstOrFail()->type);
    }

    public function test_interpretation_preserves_tables_and_increment_and_escapes_html(): void
    {
        $record = $this->record('XPHB');
        $data = app(FiveEToolsSpellNormalizer::class)->normalize($record);
        $this->assertSame('Evocação', $data['school']);
        $this->assertSame('V, S, M', $data['components']);
        $this->assertTrue($data['concentration']);
        $this->assertStringContainsString('1d8', $data['higher_levels']);
        $this->assertStringNotContainsString('5d8', $data['higher_levels']);
        $html = app(SpellStructuredContentRenderer::class)->render($data['description_data']);
        $this->assertStringContainsString('<table', $html);
        $this->assertStringContainsString('spell-roll-value', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_rules_and_damage_are_highlighted_without_executing_html(): void
    {
        $html = app(SpellStructuredContentRenderer::class)->render(null, 'The target is {@condition blinded} and takes {@damage 2d6} fire damage. <script>alert(1)</script>');
        $this->assertStringContainsString('spell-rule-term', $html);
        $this->assertStringContainsString('Regras 2024', $html);
        $this->assertStringContainsString('spell-roll-value">2d6', $html);
        $this->assertStringContainsString(' fire damage.', $html);
        $this->assertStringNotContainsString('spell-damage-type', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function test_class_index_updates_existing_spells_without_duplication(): void
    {
        $collection = SpellCollection::create(['name' => 'XPHB', 'type' => 'official', 'source_code' => 'XPHB']);
        $spell = $collection->spells()->create(app(FiveEToolsSpellNormalizer::class)->normalize($this->record('XPHB')));
        $url = 'https://example.test/classes.json';
        config(['spells.fiveetools.class_index_url' => $url]);
        Http::preventStrayRequests();
        Http::fake([$url => Http::response(['xphb' => ['teste' => [
            'class' => ['XPHB' => ['Wizard' => true, 'Sorcerer' => true], 'WoW' => ['Mage' => true]],
            'classVariant' => ['TCE' => ['Artificer' => true]],
            'subclass' => ['XPHB' => ['Fighter' => ['XPHB' => ['Eldritch Knight' => true]]]],
        ]]])]);
        $this->artisan('spells:sync-lists')->assertSuccessful();
        $this->assertSame(['wizard', 'sorcerer', 'artificer', 'eldritch_knight'], $spell->fresh()->class_lists);
        $this->artisan('spells:sync-lists')->assertSuccessful();
        $this->assertDatabaseCount('spells', 1);
    }

    private function record(string $source): array
    {
        return [
            'name' => 'Teste', 'source' => $source, 'level' => 3, 'school' => 'V', 'srd52' => true,
            'time' => [['number' => 1, 'unit' => 'action']],
            'range' => ['type' => 'point', 'distance' => ['type' => 'feet', 'amount' => 60]],
            'duration' => [['type' => 'timed', 'duration' => ['type' => 'minute', 'amount' => 1], 'concentration' => true]],
            'components' => ['v' => true, 's' => true, 'm' => ['text' => 'Componente fictício']],
            'entries' => ['Dano de {@damage 5d8}. <script>teste</script>', ['type' => 'table', 'colLabels' => ['Dado', 'Efeito'], 'rows' => [['1', 'Teste']]]],
            'entriesHigherLevel' => [['type' => 'entries', 'name' => 'At Higher Levels', 'entries' => ['Aumenta em {@scaledamage 5d8|4-9|1d8}.']]],
        ];
    }
}
