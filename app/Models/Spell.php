<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Spell extends Model
{
    protected $fillable = [
        'spell_collection_id', 'name', 'level', 'school', 'casting_time',
        'range', 'duration', 'concentration', 'ritual', 'components',
        'materials', 'description', 'higher_levels',
    ];

    protected function casts(): array
    {
        return ['level' => 'integer', 'concentration' => 'boolean', 'ritual' => 'boolean'];
    }

    public function collection(): BelongsTo
    {
        return $this->belongsTo(SpellCollection::class, 'spell_collection_id');
    }
}
