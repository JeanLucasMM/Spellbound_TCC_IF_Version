<?php

namespace App\Services\Spells;

use App\Models\Spell;
use App\Models\SpellCollection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FiveEToolsSpellImporter
{
    private const BOOKS = [
        'XPHB' => 'Livro do Jogador (2024)', 'PHB' => 'Livro do Jogador (2014)',
        'XGE' => 'Guia de Xanathar para Todas as Coisas', 'TCE' => 'Caldeirão de Tasha para Todas as Coisas',
        'SCAG' => 'Guia do Aventureiro da Costa da Espada', 'FTD' => 'Tesouro dos Dragões de Fizban',
        'XDMG' => 'Guia do Mestre (2024)', 'DMG' => 'Guia do Mestre (2014)',
    ];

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
                    'name' => self::BOOKS[strtoupper($source)] ?? strtoupper($source),
                    'type' => 'official', 'user_id' => null,
                ]);
                $spell = Spell::updateOrCreate(['external_key' => $data['external_key']], $data + ['spell_collection_id' => $collection->id]);
                $count[$spell->wasRecentlyCreated ? 'created' : 'updated']++;
            }
            return $count;
        });
    }
}
