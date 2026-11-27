<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Character extends Model
{
    public const CLASS_PRESETS = [
        'Bardo' => ['full', 'charisma'],
        'Clérigo' => ['full', 'wisdom'],
        'Druida' => ['full', 'wisdom'],
        'Feiticeiro' => ['full', 'charisma'],
        'Mago' => ['full', 'intelligence'],
        'Paladino' => ['half_up', 'charisma'],
        'Patrulheiro' => ['half_up', 'wisdom'],
        'Bruxo' => ['pact', 'charisma'],
        'Cavaleiro Arcano' => ['third', 'intelligence'],
        'Trapaceiro Arcano' => ['third', 'intelligence'],
    ];

    public const CASTING_TYPES = [
        'full' => 'Conjurador completo',
        'half_up' => 'Meio-conjurador (2024)',
        'half' => 'Meio-conjurador (arredondado para baixo)',
        'third' => '1/3 conjurador',
        'pact' => 'Magia de pacto',
        'custom' => 'Personalizado',
    ];

    public const ABILITIES = [
        'strength' => 'Força', 'dexterity' => 'Destreza', 'constitution' => 'Constituição',
        'intelligence' => 'Inteligência', 'wisdom' => 'Sabedoria', 'charisma' => 'Carisma',
    ];

    protected $fillable = [
        'user_id', 'name', 'class_name', 'level', 'image_path', 'caster_type',
        'casting_ability', 'casting_score', 'spell_save_dc_bonus', 'spell_attack_bonus_extra',
    ];

    protected $attributes = [
        'caster_type' => 'full', 'casting_ability' => 'intelligence', 'casting_score' => 10,
        'spell_save_dc_bonus' => 0, 'spell_attack_bonus_extra' => 0,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function spells(): BelongsToMany
    {
        return $this->belongsToMany(Spell::class, 'character_spells')->withPivot('prepared')->withTimestamps();
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->user_id === (int) $user->id;
    }

    public function castingType(): string
    {
        return self::CASTING_TYPES[$this->caster_type];
    }

    public function proficiencyBonus(): int
    {
        return 2 + intdiv(max(1, (int) $this->level) - 1, 4);
    }

    public function castingModifier(): int
    {
        return (int) floor(($this->casting_score - 10) / 2);
    }

    public function spellSaveDc(): int
    {
        return 8 + $this->proficiencyBonus() + $this->castingModifier() + $this->spell_save_dc_bonus;
    }

    public function spellAttackBonus(): int
    {
        return $this->proficiencyBonus() + $this->castingModifier() + $this->spell_attack_bonus_extra;
    }
}
