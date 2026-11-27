<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\Spell;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class CharacterSpellController extends Controller
{
    public function store(Request $request, Character $character): RedirectResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $data = $request->validate(['spell_id' => ['required', 'integer', 'exists:spells,id']]);
        $spell = Spell::findOrFail($data['spell_id']);
        abort_unless($spell->collection->type === 'official' || $spell->collection->isOwnedBy($request->user()), 403);

        $character->spells()->syncWithoutDetaching([$spell->id]);

        return to_route('characters.show', ['character' => $character, 'spell' => $spell->id])->with('status', 'Feitiço adicionado.');
    }

    public function update(Request $request, Character $character, Spell $spell): RedirectResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        abort_unless($character->spells()->where('spells.id', $spell->id)->exists(), 404);
        abort_if($spell->level === 0, 422);
        $data = $request->validate(['prepared' => ['required', 'boolean']]);
        $character->spells()->updateExistingPivot($spell->id, ['prepared' => $data['prepared']]);

        return to_route('characters.show', ['character' => $character, 'spell' => $spell->id]);
    }

    public function destroy(Request $request, Character $character, Spell $spell): RedirectResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $character->spells()->detach($spell->id);

        return to_route('characters.show', $character)->with('status', 'Feitiço removido do grimório.');
    }
}
