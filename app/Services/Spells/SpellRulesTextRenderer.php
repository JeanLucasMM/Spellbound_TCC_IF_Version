<?php

namespace App\Services\Spells;

class SpellRulesTextRenderer
{
    public function __construct(private Dnd2024RulesGlossary $glossary)
    {
    }

    public function render(string $text): string
    {
        $rules = $this->glossary->entries();
        $terms = array_keys($rules);
        usort($terms, fn ($a, $b) => strlen($b) <=> strlen($a));
        $pattern = '/((?<![\pL\pN])(?:\d+d\d+(?:\s*[+\-]\s*\d+)?|'.implode('|', array_map(fn ($term) => preg_quote($term, '/'), $terms)).')(?![\pL\pN]))/iu';
        $parts = preg_split($pattern, $text, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $this->escape($text);
        }

        $html = '';
        foreach ($parts as $index => $part) {
            $safe = $this->escape($part);
            $key = mb_strtolower($part);
            if ($index % 2 === 0) {
                $html .= $safe;
            } elseif (isset($rules[$key])) {
                $html .= '<span class="spell-rule-term" tabindex="0" aria-label="'.$this->escape($rules[$key]).'">'.$safe.'<span class="spell-rule-tooltip" aria-hidden="true"><small>Regras 2024</small>'.$this->escape($rules[$key]).'</span></span>';
            } else {
                $html .= '<strong class="spell-roll-value">'.$safe.'</strong>';
            }
        }
        return $html;
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
