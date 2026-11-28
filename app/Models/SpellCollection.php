<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpellCollection extends Model
{
    protected $fillable = ['user_id', 'name', 'type', 'source_code'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function spells(): HasMany
    {
        return $this->hasMany(Spell::class);
    }

    public function isOwnedBy(User $user): bool
    {
        return $this->type === 'homebrew' && (int) $this->user_id === (int) $user->id;
    }
}
