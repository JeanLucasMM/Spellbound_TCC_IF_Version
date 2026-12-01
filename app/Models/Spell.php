<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Spell extends Model
{
    public const LISTS = [
        'artificer' => 'Artífice', 'bard' => 'Bardo', 'cleric' => 'Clérigo',
        'druid' => 'Druida', 'sorcerer' => 'Feiticeiro', 'wizard' => 'Mago',
        'paladin' => 'Paladino', 'ranger' => 'Patrulheiro', 'warlock' => 'Bruxo',
        'eldritch_knight' => 'Cavaleiro Arcano', 'arcane_trickster' => 'Trapaceiro Arcano',
    ];

    public static function suggestList(?string $class): string
    {
        $name = \Illuminate\Support\Str::ascii(mb_strtolower(trim((string) $class)));
        foreach (self::LISTS as $code => $label) {
            if ($name === strtolower(\Illuminate\Support\Str::ascii($label)) || $name === str_replace('_', ' ', $code)) {
                return $code;
            }
        }
        return 'none';
    }

    public function scopeForList(Builder $query, string|array $lists): Builder
    {
        $lists = (array) $lists;
        if (in_array('all', $lists, true)) return $query;

        return $query->where(function (Builder $query) use ($lists) {
            $query->where(function (Builder $query) {
                $query->whereNull('class_lists')->whereHas('collection', fn ($collection) => $collection->where('type', 'homebrew'));
            });
            foreach (array_intersect($lists, array_keys(self::LISTS)) as $list) {
                $query->orWhereJsonContains('class_lists', $list);
            }
        });
    }

    protected $fillable = [
        'spell_collection_id', 'name', 'level', 'school', 'casting_time',
        'range', 'duration', 'concentration', 'ritual', 'components',
        'materials', 'description', 'higher_levels', 'external_key', 'source_page',
        'description_data', 'higher_level_data', 'class_lists',
    ];

    protected function casts(): array
    {
        return ['level' => 'integer', 'concentration' => 'boolean', 'ritual' => 'boolean',
            'description_data' => 'array', 'higher_level_data' => 'array', 'class_lists' => 'array'];
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(SpellCollection::class, 'spell_collection_id');
    }
}
