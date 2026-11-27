<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Character extends Model
{
    public const CLASSES = [
        'Bardo' => 'Completo', 'Clérigo' => 'Completo', 'Druida' => 'Completo',
        'Feiticeiro' => 'Completo', 'Mago' => 'Completo',
        'Paladino' => 'Meio conjurador', 'Patrulheiro' => 'Meio conjurador',
        'Bruxo' => 'Magia de pacto', 'Cavaleiro Arcano' => 'Um terço',
        'Trapaceiro Arcano' => 'Um terço',
    ];

    protected $fillable = ['user_id', 'name', 'class_name', 'level', 'image_path'];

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
        return self::CLASSES[$this->class_name];
    }
}
