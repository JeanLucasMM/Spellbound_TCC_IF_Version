<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Character extends Model
{
    public const CLASS_PRESETS = [
        'Artífice' => ['half_up', 'intelligence'],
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

    private const SLOT_TABLE = [
        1 => [2,0,0,0,0,0,0,0,0],
        2 => [3,0,0,0,0,0,0,0,0],
        3 => [4,2,0,0,0,0,0,0,0],
        4 => [4,3,0,0,0,0,0,0,0],
        5 => [4,3,2,0,0,0,0,0,0],
        6 => [4,3,3,0,0,0,0,0,0],
        7 => [4,3,3,1,0,0,0,0,0],
        8 => [4,3,3,2,0,0,0,0,0],
        9 => [4,3,3,3,1,0,0,0,0],
        10 => [4,3,3,3,2,0,0,0,0],
        11 => [4,3,3,3,2,1,0,0,0],
        12 => [4,3,3,3,2,1,0,0,0],
        13 => [4,3,3,3,2,1,1,0,0],
        14 => [4,3,3,3,2,1,1,0,0],
        15 => [4,3,3,3,2,1,1,1,0],
        16 => [4,3,3,3,2,1,1,1,0],
        17 => [4,3,3,3,2,1,1,1,1],
        18 => [4,3,3,3,3,1,1,1,1],
        19 => [4,3,3,3,3,2,1,1,1],
        20 => [4,3,3,3,3,2,2,1,1],
    ];

    protected $fillable = [
        'user_id', 'name', 'class_name', 'level', 'image_path', 'caster_type',
        'casting_ability', 'casting_score', 'spell_save_dc_bonus', 'spell_attack_bonus_extra', 'spell_lists',
    ];

    protected $attributes = [
        'caster_type' => 'full', 'casting_ability' => 'intelligence', 'casting_score' => 10,
        'spell_save_dc_bonus' => 0, 'spell_attack_bonus_extra' => 0,
    ];

    protected function casts(): array
    {
        return ['spell_lists' => 'array'];
    }

    public function effectiveSpellLists(): array
    {
        if ($this->spell_lists !== null) {
            return $this->spell_lists;
        }

        $suggested = Spell::suggestList($this->class_name);
        return $suggested === 'none' ? [] : [$suggested];
    }

    public function spellListsLabel(): string
    {
        $lists = $this->effectiveSpellLists();
        if (in_array('all', $lists, true)) return 'Todas as listas';
        if (!$lists) return 'Homebrews sem restrição';

        $labels = array_map(fn ($code) => Spell::LISTS[$code] ?? $code, $lists);
        return implode(' · ', $labels);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function spells(): BelongsToMany
    {
        return $this->belongsToMany(Spell::class, 'character_spells')->withPivot('prepared', 'personal_notes', 'image_path', 'always_prepared', 'cast_without_slot', 'free_casts_max', 'free_casts_current', 'free_casts_recovery')->withTimestamps();
    }

    public function loadouts(): HasMany
    {
        return $this->hasMany(SpellLoadout::class);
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
    public function spellSlots(): HasMany
    {
        return $this->hasMany(CharacterSpellSlot::class);
    }

    public function concentrationSpell(): BelongsTo
    {
        return $this->belongsTo(Spell::class, 'concentration_spell_id');
    }

    public function slotCapacities(): array
    {
        $level = max(1, min(20, (int) $this->level));

        if ($this->caster_type === 'pact') {
            $circle = min(5, intdiv($level + 1, 2));
            $count = match (true) {
                $level >= 17 => 4,
                $level >= 11 => 3,
                $level >= 2 => 2,
                default => 1,
            };

            return [$circle => $count];
        }

        $effective = match ($this->caster_type) {
            'full' => $level,
            'half' => intdiv($level, 2),
            'half_up' => intdiv($level + 1, 2),
            'third' => intdiv($level, 3),
            default => 0,
        };

        return array_combine(range(1, 9), self::SLOT_TABLE[$effective] ?? array_fill(0, 9, 0));
    }

    public function syncSpellSlots(): void
    {
        if ($this->caster_type === 'custom') {
            $this->spellSlots()->where('type', 'pact')->delete();
            return;
        }

        $type = $this->caster_type === 'pact' ? 'pact' : 'spell';
        $capacities = array_filter($this->slotCapacities());
        $this->spellSlots()->where('type', '!=', $type)->delete();
        $this->spellSlots()->whereNotIn('level', array_keys($capacities))->delete();

        foreach ($capacities as $level => $maximum) {
            $slot = $this->spellSlots()->firstOrNew(['type' => $type, 'level' => $level]);
            $current = $slot->exists
                ? min($maximum, $slot->current + max(0, $maximum - $slot->maximum))
                : $maximum;
            $slot->fill(['maximum' => $maximum, 'current' => $current]);
            if ($slot->isDirty()) {
                $slot->save();
            }
        }
    }
}
