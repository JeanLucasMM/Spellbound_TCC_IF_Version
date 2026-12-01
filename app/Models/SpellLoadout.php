<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpellLoadout extends Model
{
    protected $fillable = ['name', 'description', 'spell_ids'];
    protected $casts = ['spell_ids' => 'array'];

    public function removeSpell(int $spellId): void
    {
        $ids = array_values(array_filter($this->spell_ids, fn ($id) => (int) $id !== $spellId));
        if ($ids !== $this->spell_ids) $this->update(['spell_ids' => $ids]);
    }
}
