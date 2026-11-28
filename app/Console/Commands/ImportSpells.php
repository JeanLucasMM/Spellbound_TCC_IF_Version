<?php

namespace App\Console\Commands;

use App\Services\Spells\FiveEToolsClient;
use App\Services\Spells\FiveEToolsSpellImporter;
use Illuminate\Console\Command;
use Throwable;

class ImportSpells extends Command
{
    protected $signature = 'spells:import {--source=*} {--list} {--include-non-srd}';
    protected $description = 'Importa feitiços por fonte do 5etools';

    public function handle(FiveEToolsClient $client, FiveEToolsSpellImporter $importer): int
    {
        try {
            $manifest = $client->manifest();
            if ($this->option('list')) {
                $this->table(['Fonte', 'Arquivo'], array_map(fn ($source, $file) => [$source, $file], array_keys($manifest), $manifest));
                return self::SUCCESS;
            }
            $sources = $this->option('source') ?: ['XPHB'];
            $manifest = array_change_key_case($manifest, CASE_UPPER);
            foreach ($sources as $source) {
                if (!isset($manifest[strtoupper($source)])) {
                    $this->error('Fonte desconhecida: '.$source);
                    return self::FAILURE;
                }
            }
            if ($this->option('include-non-srd') && !$this->confirm('Confirma possuir autorização para utilizar esse conteúdo fora do SRD 5.2?')) {
                return self::FAILURE;
            }
            foreach (array_unique(array_map('strtoupper', $sources)) as $source) {
                $count = $importer->import($source, $manifest[$source], (bool) $this->option('include-non-srd'));
                $this->info($source.': '.$count['created'].' criados, '.$count['updated'].' atualizados, '.$count['skipped'].' ignorados.');
            }
            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
