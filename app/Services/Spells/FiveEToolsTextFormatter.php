<?php

namespace App\Services\Spells;

class FiveEToolsTextFormatter
{
    public function entriesToText(mixed $entries): string
    {
        return implode("\n\n", array_values(array_filter(array_map('trim', $this->extract($entries)), fn ($part) => $part !== '')));
    }

    public function cleanInlineTags(string $text): string
    {
        $text = str_replace(['{@h}', '{@hitYourSpellAttack}', '{@dcYourSpellSave}'], ['', 'seu modificador de ataque mágico', 'sua CD de magia'], $text);
        $previous = null;
        for ($i = 0; $i < 12 && $previous !== $text; $i++) {
            $previous = $text;
            $text = preg_replace_callback('/\{@([a-zA-Z][a-zA-Z0-9]*)\s+([^{}]+)\}/u', function (array $matches): string {
                $tag = strtolower($matches[1]);
                $parts = explode('|', $matches[2]);
                $first = trim($parts[0] ?? '');
                if (in_array($tag, ['link', 'book', '5etools'], true)) {
                    return $first;
                }
                if (in_array($tag, ['spell', 'condition', 'creature', 'item', 'sense', 'skill', 'action'], true)) {
                    return trim($parts[2] ?? $first) ?: $first;
                }
                return $first;
            }, $text) ?? $text;
        }
        $text = preg_replace('/\s*\[(?:Area of Effect|Área de Efeito)\]/iu', '', $text) ?? $text;
        $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
        return trim(preg_replace("/[ \t]*\n[ \t]*/u", "\n", $text) ?? $text);
    }

    public function correctUpcast(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map(fn ($item) => $this->correctUpcast($item), $value);
        }
        if (!is_string($value)) {
            return $value;
        }
        return preg_replace('/\{@scaledamage\s+([^|{}]+)\|([^|{}]+)\|([^|{}]+)(?:\|[^{}]*)?\}/iu', '$3', $value) ?? $value;
    }

    private function extract(mixed $value): array
    {
        if (is_string($value)) {
            return [$this->cleanInlineTags($value)];
        }
        if (is_numeric($value)) {
            return [(string) $value];
        }
        if (!is_array($value)) {
            return [];
        }
        $result = [];
        if (array_is_list($value)) {
            foreach ($value as $item) {
                array_push($result, ...$this->extract($item));
            }
            return $result;
        }
        if (is_string($value['name'] ?? null)) {
            $result[] = $this->cleanInlineTags($value['name']);
        }
        if (($value['type'] ?? null) === 'table') {
            if (is_string($value['caption'] ?? null)) {
                $result[] = $this->cleanInlineTags($value['caption']);
            }
            if (is_array($value['colLabels'] ?? null)) {
                $result[] = implode(' | ', array_map(fn ($item) => $this->entriesToText($item), $value['colLabels']));
            }
            foreach ($value['rows'] ?? [] as $row) {
                if (is_array($row)) {
                    $result[] = implode(' | ', array_map(fn ($cell) => str_replace("\n", ' ', $this->entriesToText($cell)), $row));
                }
            }
            return $result;
        }
        foreach (['entry', 'entries', 'items'] as $key) {
            if (array_key_exists($key, $value)) {
                array_push($result, ...$this->extract($value[$key]));
            }
        }
        return $result;
    }
}
