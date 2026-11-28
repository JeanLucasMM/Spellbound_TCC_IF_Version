<?php

namespace App\Services\Spells;

class SpellStructuredContentRenderer
{
    public function __construct(private FiveEToolsTextFormatter $formatter)
    {
    }

    public function render(mixed $entries, ?string $fallback = null, bool $higherLevel = false): string
    {
        $body = $this->blocks($entries, 0, $higherLevel);
        return $body !== '' ? $body : $this->blocks($fallback, 0, $higherLevel);
    }

    private function inline(string $text): string
    {
        $text = htmlspecialchars($this->formatter->cleanInlineTags($text), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return preg_replace('/(?<![\pL\pN])(\d+d\d+(?:\s*[+\-]\s*\d+)?)(?![\pL\pN])/iu', '<strong class="spell-roll-value">$1</strong>', $text) ?? $text;
    }

    private function blocks(mixed $value, int $depth, bool $higher): string
    {
        if ($depth >= 14 || $value === null) {
            return '';
        }
        if (is_string($value) || is_numeric($value)) {
            $parts = preg_split('/\R{2,}/u', trim((string) $value)) ?: [];
            return implode('', array_map(fn ($part) => $part === '' ? '' : '<p>'.nl2br($this->inline($part), false).'</p>', $parts));
        }
        if (!is_array($value)) {
            return '';
        }
        if (array_is_list($value)) {
            return implode('', array_map(fn ($item) => $this->blocks($item, $depth + 1, $higher), $value));
        }
        $type = $value['type'] ?? 'entries';
        if ($type === 'table') {
            return $this->table($value, $depth + 1, $higher);
        }
        if ($type === 'list') {
            $rows = '';
            foreach ($value['items'] ?? [] as $item) {
                $rows .= '<li>'.$this->blocks($item, $depth + 1, $higher).'</li>';
            }
            return $rows ? '<ul class="sb-spell-list">'.$rows.'</ul>' : '';
        }
        $name = (string) ($value['name'] ?? '');
        $body = '';
        if ($name !== '' && !($higher && preg_match('/^(?:at higher levels?|using a higher.level spell slot|cantrip upgrades?|cantrip scaling)\s*[:.]?$/iu', trim($name)))) {
            $body .= '<p class="sb-spell-subheading"><strong>'.$this->inline($name).'</strong></p>';
        }
        foreach (['entry', 'entries', 'items'] as $key) {
            $body .= $this->blocks($value[$key] ?? null, $depth + 1, $higher);
        }
        if ($type === 'cell' && isset($value['roll'])) {
            $roll = $value['roll'];
            $body .= $this->inline((string) ($roll['exact'] ?? (($roll['min'] ?? '').'–'.($roll['max'] ?? ''))));
        }
        return in_array($type, ['quote', 'inset', 'insetreadaloud'], true) ? '<blockquote class="sb-spell-quote">'.$body.'</blockquote>' : $body;
    }

    private function table(array $data, int $depth, bool $higher): string
    {
        $html = '<div class="sb-spell-table-wrap"><table class="sb-spell-table">';
        if (!empty($data['caption'])) {
            $html .= '<caption>'.$this->inline((string) $data['caption']).'</caption>';
        }
        if (!empty($data['colLabels'])) {
            $html .= '<thead><tr>';
            foreach ($data['colLabels'] as $label) {
                $html .= '<th scope="col">'.$this->inline($this->formatter->entriesToText($label)).'</th>';
            }
            $html .= '</tr></thead>';
        }
        $html .= '<tbody>';
        foreach ($data['rows'] ?? [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            $html .= '<tr>';
            foreach ($row['row'] ?? $row as $cell) {
                $html .= '<td>'.$this->blocks($cell, $depth + 1, $higher).'</td>';
            }
            $html .= '</tr>';
        }
        return $html.'</tbody></table></div>';
    }
}
