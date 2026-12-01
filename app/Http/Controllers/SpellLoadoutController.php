<?php

namespace App\Http\Controllers;

use App\Models\Character;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SpellLoadoutController extends Controller
{
    public function store(Request $request, Character $character): JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        DB::transaction(function () use ($request, $character) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $character->loadouts()->create($this->validateLoadout($request, $character));
        });
        return response()->json(['message' => 'Loadout salvo.']);
    }

    public function update(Request $request, Character $character, int $loadout): JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        DB::transaction(function () use ($request, $character, $loadout) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $character->loadouts()->findOrFail($loadout)->update($this->validateLoadout($request, $character));
        });
        return response()->json(['message' => 'Loadout atualizado.']);
    }

    public function apply(Request $request, Character $character, int $loadout): JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        DB::transaction(function () use ($character, $loadout) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $saved = $character->loadouts()->findOrFail($loadout);
            foreach ($character->spells()->where('level', '>', 0)->wherePivot('always_prepared', false)->get() as $spell) {
                $character->spells()->updateExistingPivot($spell->id, ['prepared' => in_array($spell->id, array_map('intval', $saved->spell_ids), true)]);
            }
        });
        return response()->json(['message' => 'Loadout aplicado.']);
    }

    public function destroy(Request $request, Character $character, int $loadout): JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $character->loadouts()->findOrFail($loadout)->delete();
        return response()->json(['message' => 'Loadout excluído.']);
    }
    private function validateLoadout(Request $request, Character $character): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'description' => ['nullable', 'string', 'max:255'],
            'spell_ids' => ['sometimes', 'array'],
            'spell_ids.*' => ['integer', 'distinct'],
        ]);
        $ids = $character->spells()->where('level', '>', 0)->wherePivot('always_prepared', false)->pluck('spells.id')->all();
        abort_if(array_diff($data['spell_ids'] ?? [], $ids), 422, 'Seleção de feitiços inválida.');
        $data['spell_ids'] = array_map('intval', $data['spell_ids'] ?? []);
        return $data;
    }
}
