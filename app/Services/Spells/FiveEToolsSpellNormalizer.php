<?php

namespace App\Services\Spells;

use InvalidArgumentException;

class FiveEToolsSpellNormalizer
{
    private const SCHOOLS = [
        'A' => 'Abjuração', 'C' => 'Conjuração', 'D' => 'Adivinhação', 'E' => 'Encantamento',
        'V' => 'Evocação', 'I' => 'Ilusão', 'N' => 'Necromancia', 'T' => 'Transmutação',
    ];

    public function __construct(private FiveEToolsTextFormatter $formatter)
    {
    }

    public function normalize(array $spell): array
    {
        $name = trim((string) ($spell['name'] ?? ''));
        $source = trim((string) ($spell['source'] ?? ''));
        $level = $spell['level'] ?? null;
        $school = self::SCHOOLS[$spell['school'] ?? ''] ?? null;
        if ($name === '' || $source === '' || !is_int($level) || $level < 0 || $level > 9 || !$school) {
            throw new InvalidArgumentException('Feitiço com identificação, círculo ou escola inválida.');
        }
        $components = $spell['components'] ?? [];
        $materials = $components['m'] ?? null;
        $description = $spell['entries'] ?? [];
        $higher = $this->formatter->correctUpcast($spell['entriesHigherLevel'] ?? []);
        $higherText = $this->formatter->entriesToText($higher);
        $higherText = trim(preg_replace('/^(?:At Higher Levels|Using a Higher-Level Spell Slot|Cantrip Upgrade)\.?\s*/iu', '', $higherText) ?? $higherText);
        return [
            'external_key' => mb_strtolower($source.'|'.preg_replace('/\s+/u', ' ', $name)),
            'name' => $name, 'level' => $level, 'school' => $school,
            'casting_time' => $this->castingTime($spell['time'] ?? []),
            'range' => $this->range($spell['range'] ?? []),
            'duration' => $this->duration($spell['duration'] ?? []),
            'concentration' => count(array_filter($spell['duration'] ?? [], fn ($d) => !empty($d['concentration']))) > 0,
            'ritual' => (bool) ($spell['meta']['ritual'] ?? false),
            'components' => implode(', ', array_map('strtoupper', array_keys(array_filter(array_intersect_key($components, array_flip(['v','s','m','r'])))))),
            'materials' => is_string($materials) ? $this->formatter->cleanInlineTags($materials) : (is_array($materials) ? $this->formatter->cleanInlineTags((string) ($materials['text'] ?? '')) : null),
            'description' => $this->formatter->entriesToText($description),
            'higher_levels' => $higherText ?: null,
            'description_data' => $description,
            'higher_level_data' => $higher ?: null,
            'source_page' => isset($spell['page']) && is_numeric($spell['page']) ? (int) $spell['page'] : null,
        ];
    }

    private function castingTime(array $times): string
    {
        $parts = [];
        foreach ($times as $time) {
            $number = $time['number'] ?? 1;
            $unit = match ($time['unit'] ?? '') {
                'action' => $number == 1 ? 'ação' : 'ações',
                'bonus' => 'ação bônus', 'reaction' => 'reação',
                'round' => $number == 1 ? 'rodada' : 'rodadas',
                'minute' => $number == 1 ? 'minuto' : 'minutos',
                'hour' => $number == 1 ? 'hora' : 'horas',
                default => $time['unit'] ?? 'especial',
            };
            $parts[] = $number.' '.$unit.(isset($time['condition']) ? ' — '.$this->formatter->cleanInlineTags($time['condition']) : '');
        }
        return implode(' / ', $parts) ?: 'Especial';
    }

    private function range(array $range): string
    {
        $type = $range['type'] ?? 'special';
        $distance = $range['distance'] ?? [];
        $unit = $distance['type'] ?? '';
        $special = ['self' => 'Pessoal', 'touch' => 'Toque', 'sight' => 'Visão', 'unlimited' => 'Ilimitado', 'plane' => 'Mesmo plano'];
        if (isset($special[$unit])) {
            return $special[$unit];
        }
        if (isset($distance['amount'])) {
            $amount = $distance['amount'].' '.match ($unit) {'feet' => 'ft.', 'miles' => 'milhas', default => $unit};
            $shape = ['cone' => 'Cone', 'cube' => 'Cubo', 'line' => 'Linha', 'radius' => 'Raio', 'sphere' => 'Esfera', 'hemisphere' => 'Hemisfério', 'cylinder' => 'Cilindro'];
            return isset($shape[$type]) ? $shape[$type].' '.$amount : $amount;
        }
        return $type === 'special' ? 'Especial' : $type;
    }

    private function duration(array $durations): string
    {
        $parts = [];
        foreach ($durations as $duration) {
            $type = $duration['type'] ?? 'special';
            if ($type === 'timed') {
                $amount = $duration['duration']['amount'] ?? 1;
                $unit = $duration['duration']['type'] ?? 'round';
                $units = ['turn' => ['turno','turnos'], 'round' => ['rodada','rodadas'], 'minute' => ['minuto','minutos'], 'hour' => ['hora','horas'], 'day' => ['dia','dias'], 'week' => ['semana','semanas'], 'year' => ['ano','anos']];
                $parts[] = (!empty($duration['concentration']) || !empty($duration['duration']['upTo']) ? 'Até ' : '').$amount.' '.($units[$unit][$amount == 1 ? 0 : 1] ?? $unit);
            } elseif ($type === 'permanent') {
                $ends = array_map(fn ($end) => ['dispel' => 'dissipado', 'trigger' => 'ativado', 'discharge' => 'descarregado'][$end] ?? $end, $duration['ends'] ?? []);
                $parts[] = $ends ? 'Até ser '.implode(' ou ', $ends) : 'Permanente';
            } else {
                $parts[] = $type === 'instant' ? 'Instantânea' : 'Especial';
            }
        }
        return implode(' / ', $parts) ?: 'Especial';
    }
}
