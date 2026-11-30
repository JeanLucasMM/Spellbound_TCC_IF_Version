<?php

namespace App\Services\Spells;

use App\Models\Spell;
use App\Models\SpellCollection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FiveEToolsSpellImporter
{
    public function __construct(private FiveEToolsClient $client, private FiveEToolsSpellNormalizer $normalizer)
    {
    }

    public function import(string $source, string $filename, bool $includeNonSrd = false): array
    {
        $records = $this->client->spellsFromFile($filename);
        return DB::transaction(function () use ($source, $records, $includeNonSrd) {
            $count = ['created' => 0, 'updated' => 0, 'skipped' => 0];
            $collection = null;
            foreach ($records as $record) {
                if (!is_array($record)) {
                    throw new RuntimeException('Registro de feitiço inválido.');
                }
                if (strcasecmp((string) ($record['source'] ?? ''), $source) !== 0 || (!$includeNonSrd && empty($record['srd52']))) {
                    $count['skipped']++;
                    continue;
                }
                $data = $this->normalizer->normalize($record);
                $collection ??= SpellCollection::firstOrCreate(['source_code' => strtoupper($source)], [
                    'name' => SpellCollection::BOOK_NAMES[strtoupper($source)] ?? strtoupper($source),
                    'type' => 'official', 'user_id' => null,
                ]);
                $spell = Spell::updateOrCreate(['external_key' => $data['external_key']], $data + ['spell_collection_id' => $collection->id]);
                $count[$spell->wasRecentlyCreated ? 'created' : 'updated']++;
            }
            return $count;
        });
    }
}
