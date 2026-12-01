<?php

namespace App\Http\Controllers;

use App\Models\SpellCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SpellCollectionController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('createCollection', [
            'name' => ['required', 'string', 'max:100', Rule::unique('spell_collections')->where('user_id', $request->user()->id)],
        ]);

        $collection = SpellCollection::create([
            'name' => $data['name'],
            'user_id' => $request->user()->id,
            'type' => 'homebrew',
        ]);

        return to_route('spells.index', ['collection' => $collection->id])->with('status', 'Coleção criada.');
    }

    public function update(Request $request, SpellCollection $collection): RedirectResponse
    {
        abort_unless($collection->isOwnedBy($request->user()), 403);

        $data = $request->validateWithBag('renameCollection', [
            'name' => ['required', 'string', 'max:100', Rule::unique('spell_collections')->where('user_id', $request->user()->id)->ignore($collection->id)],
        ]);

        $collection->update($data);

        return to_route('spells.index', ['collection' => $collection->id])->with('status', 'Coleção atualizada.');
    }

    public function destroy(Request $request, SpellCollection $collection): RedirectResponse
    {
        abort_unless($collection->isOwnedBy($request->user()), 403);

        if ($collection->spells()->exists()) {
            return back()->withErrors(['collection' => 'Remova ou mova os feitiços antes de excluir a coleção.']);
        }

        $collection->delete();

        return to_route('spells.index')->with('status', 'Coleção excluída.');
    }
}
