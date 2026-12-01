<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CharacterSpellSlot extends Model
{
    protected $fillable = ['character_id', 'type', 'level', 'maximum', 'current'];

    public function adjustCapacity(int $maximum): void
    {
        $current = $this->exists
            ? min($maximum, $this->current + max(0, $maximum - $this->maximum))
            : $maximum;

        $this->fill(['maximum' => $maximum, 'current' => $current]);
    }

    public function character(): BelongsTo
    {
        return $this->belongsTo(Character::class);
    }

    protected function casts(): array
    {
        return ['level' => 'integer', 'maximum' => 'integer', 'current' => 'integer'];
    }
}
