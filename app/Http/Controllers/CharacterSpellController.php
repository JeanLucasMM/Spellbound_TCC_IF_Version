<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\Spell;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CharacterSpellController extends Controller
{
    public function store(Request $request, Character $character): RedirectResponse|JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $data = $request->validate(['spell_id' => ['required', 'integer', 'exists:spells,id'], 'catalog_search' => ['nullable', 'string', 'max:150']]);
        $spell = Spell::findOrFail($data['spell_id']);
        abort_unless($spell->collection->type === 'official' || $spell->collection->isOwnedBy($request->user()), 403);

        DB::transaction(function () use ($character, $spell) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            abort_unless(Spell::whereKey($spell->id)->forList($character->effectiveSpellLists())->exists(), 422, 'Feitiço fora da lista de conjuração selecionada.');
            $character->spells()->syncWithoutDetaching([$spell->id]);
        });

        if ($request->expectsJson()) return response()->json(['message' => 'Feitiço adicionado.']);
        return to_route('characters.show', $request->boolean('catalog')
            ? ['character' => $character, 'catalog' => 1, 'search' => $data['catalog_search'] ?? null]
            : ['character' => $character, 'spell' => $spell->id])->with('status', 'Feitiço adicionado.');
    }

    public function update(Request $request, Character $character, Spell $spell): RedirectResponse|JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        abort_unless($character->spells()->where('spells.id', $spell->id)->exists(), 404);
        abort_if($spell->level === 0, 422);
        $data = $request->validate(['prepared' => ['required', 'boolean']]);
        DB::transaction(function () use ($character, $spell, $data) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $linked = $character->spells()->where('spells.id', $spell->id)->firstOrFail();
            abort_if($linked->pivot->always_prepared && !$data['prepared'], 422, 'Este feitiço está sempre preparado.');
            $character->spells()->updateExistingPivot($spell->id, ['prepared' => $data['prepared']]);
        });

        if ($request->expectsJson()) return response()->json(['message' => 'Preparação atualizada.']);
        return to_route('characters.show', $request->boolean('from_list')
            ? ['character' => $character]
            : ['character' => $character, 'spell' => $spell->id]);
    }

    public function resources(Request $request, Character $character, Spell $spell): JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        abort_if($spell->level === 0, 422);
        $data = $request->validate([
            'always_prepared' => ['required', 'boolean'],
            'cast_without_slot' => ['required', 'boolean'],
            'free_casts_max' => ['required', 'integer', 'between:0,999'],
            'free_casts_current' => ['required', 'integer', 'min:0', 'lte:free_casts_max'],
            'free_casts_recovery' => ['required', 'in:manual,short_rest,long_rest,day'],
        ]);
        DB::transaction(function () use ($character, $spell, $data) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $character->spells()->where('spells.id', $spell->id)->firstOrFail();
            if ($data['always_prepared']) $data['prepared'] = true;
            $character->spells()->updateExistingPivot($spell->id, $data);
        });
        return response()->json(['message' => 'Recursos do feitiço atualizados.']);
    }

    public function destroy(Request $request, Character $character, Spell $spell): RedirectResponse|JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $path = DB::transaction(function () use ($character, $spell) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            if ((int) $character->concentration_spell_id === $spell->id) {
                $character->concentration_spell_id = null;
                $character->save();
            }
            $path = $character->spells()->where('spells.id', $spell->id)->first()?->pivot->image_path;
            $character->spells()->detach($spell->id);
            foreach ($character->loadouts()->get() as $loadout) $loadout->removeSpell($spell->id);
            return $path;
        });
        if ($path) Storage::disk('local')->delete($path);
        if ($request->expectsJson()) return response()->json(['message' => 'Feitiço removido.']);

        return to_route('characters.show', $character)->with('status', 'Feitiço removido do grimório.');
    }
    public function notes(Request $request, Character $character, Spell $spell): JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $data = $request->validate(['personal_notes' => ['nullable', 'string', 'max:8000']]);
        DB::transaction(function () use ($character, $spell, $data) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $character->spells()->whereKey($spell->id)->firstOrFail();
            $character->spells()->updateExistingPivot($spell->id, ['personal_notes' => $data['personal_notes'] ?? null]);
        });
        return response()->json(['message' => 'Anotação salva.']);
    }

    public function image(Request $request, Character $character, Spell $spell): StreamedResponse
    {
        $path = $this->linkedSpell($request, $character, $spell)->pivot->image_path;
        abort_unless($path && Storage::disk('local')->exists($path), 404);
        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function uploadImage(Request $request, Character $character, Spell $spell): JsonResponse
    {
        $this->linkedSpell($request, $character, $spell);
        $request->validate(['image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:10240', 'dimensions:max_width=4000,max_height=4000']]);
        $path = $request->file('image')->store('spell-images', 'local');
        abort_unless($path, 500);
        try {
            $this->replaceImage($character, $spell, $path);
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }
        return response()->json(['message' => 'Imagem salva.']);
    }

    public function removeImage(Request $request, Character $character, Spell $spell): JsonResponse
    {
        $this->linkedSpell($request, $character, $spell);
        $this->replaceImage($character, $spell, null);
        return response()->json(['message' => 'Imagem removida.']);
    }

    private function linkedSpell(Request $request, Character $character, Spell $spell): Spell
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        return $character->spells()->where('spells.id', $spell->id)->firstOrFail();
    }

    private function replaceImage(Character $character, Spell $spell, ?string $path): void
    {
        $old = DB::transaction(function () use ($character, $spell, $path) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $previous = $character->spells()->where('spells.id', $spell->id)->firstOrFail()->pivot->image_path;
            $character->spells()->updateExistingPivot($spell->id, ['image_path' => $path]);
            return $previous;
        });
        if ($old) Storage::disk('local')->delete($old);
    }
}
