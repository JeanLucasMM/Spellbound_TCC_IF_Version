<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SpellCollection extends Model
{
    public const BOOK_NAMES = [
        'AAG' => "Astral Adventurer's Guide",
        'AI' => 'Acquisitions Incorporated',
        'AITFR-AVT' => 'Adventures in the Forgotten Realms: A Verdant Tomb',
        'AU' => 'Arcana Unleashed',
        'BMT' => 'The Book of Many Things',
        'EFA' => 'Eberron: Forge of the Artificer',
        'EGW' => "Explorer's Guide to Wildemount",
        'FRHOF' => 'Forgotten Realms: Heroes of Faerûn',
        'FTD' => 'Tesouro dos Dragões de Fizban',
        'GGR' => "Guildmasters' Guide to Ravnica",
        'IDROTF' => 'Icewind Dale: Rime of the Frostmaiden',
        'LLK' => 'Lost Laboratory of Kwalish',
        'PHB' => 'Livro do Jogador (2014)',
        'SATO' => 'Sigil and the Outlands',
        'SCC' => 'Strixhaven: A Curriculum of Chaos',
        'TCE' => 'Caldeirão de Tasha para Todas as Coisas',
        'WOW' => 'D&D: World of Warcraft',
        'XGE' => 'Guia de Xanathar para Todas as Coisas',
        'XPHB' => 'Livro do Jogador (2024)',
        'SCAG' => 'Guia do Aventureiro da Costa da Espada',
        'DMG' => 'Guia do Mestre (2014)',
        'XDMG' => 'Guia do Mestre (2024)',
    ];

    protected $fillable = ['user_id', 'name', 'type', 'source_code'];

    public function getNameAttribute(string $value): string
    {
        return $this->type === 'official'
            ? (self::BOOK_NAMES[strtoupper((string) $this->source_code)] ?? $value)
            : $value;
    }

    public function catalogGroup(): string
    {
        return match (true) {
            $this->type === 'homebrew' => 'homebrew',
            strtoupper((string) $this->source_code) === 'WOW' => 'partner',
            default => 'official',
        };
    }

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
