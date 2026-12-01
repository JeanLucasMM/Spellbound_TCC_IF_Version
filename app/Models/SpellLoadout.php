<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpellLoadout extends Model
{
    protected $fillable = ['name', 'description', 'spell_ids'];
    protected $casts = ['spell_ids' => 'array'];
}
