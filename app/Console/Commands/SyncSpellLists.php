<?php

namespace App\Console\Commands;

use App\Models\Spell;
use App\Services\Spells\FiveEToolsClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class SyncSpellLists extends Command
{
    protected $signature = 'spells:sync-lists';
    protected $description = 'Atualiza as listas de classes dos feitiços importados';

    public function handle(FiveEToolsClient $client): int
    {
        try {
            $index = $client->classIndex();
            $matched = 0;
            $missing = 0;
            DB::transaction(function () use ($index, &$matched, &$missing) {
                Spell::whereNotNull('external_key')->whereHas('collection', fn ($q) => $q->where('type', 'official'))
                    ->chunkById(100, function ($spells) use ($index, &$matched, &$missing) {
                        foreach ($spells as $spell) {
                            [$source, $name] = explode('|', $spell->external_key, 2);
                            $entry = $index[$source][$name] ?? null;
                            if (!is_array($entry)) {
                                $missing++;
                                continue;
                            }
                            $spell->update(['class_lists' => self::lists($entry)]);
                            $matched++;
                        }
                    });
            });
            $this->info("{$matched} registros classificados; {$missing} sem correspondência no índice.");
            return self::SUCCESS;
        } catch (Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
    }

    public static function lists(array $entry): array
    {
        $lists = [];
        foreach (['class', 'classVariant'] as $kind) {
            foreach ($entry[$kind] ?? [] as $source => $classes) {
                if (!in_array(strtoupper($source), ['PHB', 'XPHB', 'TCE', 'EFA', 'ERLW'], true)) continue;
                foreach (array_keys($classes) as $name) {
                    $code = strtolower($name);
                    if (isset(Spell::LISTS[$code])) $lists[] = $code;
                }
            }
        }
        foreach ($entry['subclass'] ?? [] as $source => $classes) {
            if (!in_array(strtoupper($source), ['PHB', 'XPHB'], true)) continue;
            foreach (['Fighter' => 'eldritch_knight', 'Rogue' => 'arcane_trickster'] as $class => $code) {
                foreach ($classes[$class] ?? [] as $subclasses) {
                    foreach ($subclasses as $name => $data) {
                        if (strtolower($name) === str_replace('_', ' ', $code)) $lists[] = $code;
                    }
                }
            }
        }
        return array_values(array_unique($lists));
    }
}
