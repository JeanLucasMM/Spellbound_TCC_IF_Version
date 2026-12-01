<?php

namespace App\Services\Spells;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class FiveEToolsClient
{
    public function manifest(): array
    {
        $data = $this->getJson(config('spells.fiveetools.index_url'));
        if ($data === []) {
            throw new RuntimeException('O índice de feitiços retornou vazio.');
        }
        foreach ($data as $source => $file) {
            if (!is_string($source) || !is_string($file) || !preg_match('/^[a-z0-9_-]+\.json$/iD', $file)) {
                throw new RuntimeException('Registro inválido no índice de feitiços.');
            }
        }
        ksort($data, SORT_NATURAL | SORT_FLAG_CASE);
        return $data;
    }

    public function spellsFromFile(string $filename): array
    {
        if (!preg_match('/^[a-z0-9_-]+\.json$/iD', $filename)) {
            throw new RuntimeException('Nome de arquivo inválido.');
        }
        $data = $this->getJson(rtrim(config('spells.fiveetools.base_url'), '/').'/'.$filename);
        if (!is_array($data['spell'] ?? null)) {
            throw new RuntimeException('Arquivo sem lista de feitiços.');
        }
        return $data['spell'];
    }

    public function classIndex(): array
    {
        $data = $this->getJson(config('spells.fiveetools.class_index_url'));
        if ($data === [] || !isset($data['xphb']) || !is_array($data['xphb'])) {
            throw new RuntimeException('Índice de listas de feitiços inválido.');
        }
        return $data;
    }

    private function getJson(string $url): array
    {
        $data = Http::acceptJson()->withUserAgent('Spellbound/1.0')
            ->timeout(config('spells.fiveetools.timeout'))
            ->retry(config('spells.fiveetools.retries'), 750)->get($url)->throw()->json();
        if (!is_array($data)) {
            throw new RuntimeException('Resposta JSON inválida.');
        }
        return $data;
    }
}
