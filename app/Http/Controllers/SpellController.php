<?php

namespace App\Http\Controllers;

use App\Models\Spell;
use App\Models\SpellCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SpellController extends Controller
{
    private const SCHOOLS = ['Abjuração', 'Adivinhação', 'Conjuração', 'Encantamento', 'Evocação', 'Ilusão', 'Necromancia', 'Transmutação'];

    public function index(Request $request): View
    {
        $collections = SpellCollection::query()
            ->where(fn ($query) => $query->where('type', 'official')->orWhere('user_id', $request->user()->id))
            ->withCount('spells')->get()->sortBy('name')->values();

        $selected = $request->filled('collection')
            ? $collections->firstWhere('id', $request->integer('collection'))
            : ($collections->firstWhere('source_code', 'XPHB') ?? $collections->first());

        abort_if($request->filled('collection') && ! $selected, 404);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'level' => ['nullable', 'integer', 'between:0,9'],
            'school' => ['nullable', Rule::in(self::SCHOOLS)],
            'spell_list' => ['nullable', Rule::in(['all', ...array_keys(Spell::LISTS)])],
        ]);
        $search = trim($filters['search'] ?? '');
        $level = $filters['level'] ?? null;
        $school = $filters['school'] ?? null;
        $spells = $selected?->spells()
            ->forList($filters['spell_list'] ?? 'all')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->when($level !== null, fn ($query) => $query->where('level', $level))
            ->when($school !== null, fn ($query) => $query->where('school', $school))
            ->with('collection')->orderBy('level')->orderBy('name')->orderBy('id')->paginate(20)->withQueryString()->appends(['collection' => $selected->id]);

        $reading = $spells?->getCollection()->firstWhere('id', $request->integer('spell')) ?? $spells?->getCollection()->first();

        return view('spells.index', ['reading' => $reading, 'collections' => $collections, 'selected' => $selected, 'spells' => $spells, 'schools' => self::SCHOOLS]);
    }

    public function create(Request $request): View
    {
        abort_unless($request->filled('collection'), 403);
        $collection = $this->ownedCollections($request)->findOrFail($request->integer('collection'));

        return view('spells.form', ['spell' => new Spell(['spell_collection_id' => $collection->id, 'level' => 0]), 'collections' => collect([$collection]), 'schools' => self::SCHOOLS]);
    }

    public function store(Request $request): RedirectResponse
    {
        $spell = Spell::create($this->validateSpell($request));

        return to_route('spells.index', ['collection' => $spell->spell_collection_id])->with('status', 'Feitiço criado.');
    }

    public function edit(Request $request, Spell $spell): View
    {
        abort_unless($spell->collection->isOwnedBy($request->user()), 403);

        return view('spells.form', ['spell' => $spell, 'collections' => $this->ownedCollections($request)->get(), 'schools' => self::SCHOOLS]);
    }

    public function update(Request $request, Spell $spell): RedirectResponse
    {
        abort_unless($spell->collection->isOwnedBy($request->user()), 403);
        $spell->update($this->validateSpell($request));

        return to_route('spells.index', ['collection' => $spell->spell_collection_id])->with('status', 'Feitiço atualizado.');
    }

    public function destroy(Request $request, Spell $spell): RedirectResponse
    {
        abort_unless($spell->collection->isOwnedBy($request->user()), 403);
        $collectionId = $spell->spell_collection_id;
        $spell->delete();

        return to_route('spells.index', ['collection' => $collectionId])->with('status', 'Feitiço excluído.');
    }

    private function ownedCollections(Request $request)
    {
        return SpellCollection::where('user_id', $request->user()->id)->where('type', 'homebrew')->orderBy('name');
    }

    private function validateSpell(Request $request): array
    {
        $data = $request->validate([
            'spell_collection_id' => ['required', 'integer', Rule::exists('spell_collections', 'id')->where('user_id', $request->user()->id)->where('type', 'homebrew')],
            'name' => ['required', 'string', 'max:150'],
            'class_lists' => ['nullable', 'array'],
            'class_lists.*' => [Rule::in(array_keys(Spell::LISTS)), 'distinct'],
            'level' => ['required', 'integer', 'between:0,9'],
            'school' => ['required', Rule::in(self::SCHOOLS)],
            'casting_time' => ['required', 'string', 'max:100'],
            'range' => ['required', 'string', 'max:100'],
            'duration' => ['required', 'string', 'max:100'],
            'components' => ['nullable', 'string', 'max:30'],
            'components_set' => ['sometimes', 'boolean'],
            'component_codes' => ['nullable', 'array', 'max:3'],
            'component_codes.*' => [Rule::in(['V', 'S', 'M']), 'distinct'],
            'materials' => ['nullable', 'string', 'max:2000'],
            'description' => ['required', 'string', 'max:20000'],
            'higher_levels' => ['nullable', 'string', 'max:10000'],
            'concentration' => ['sometimes', 'boolean'],
            'ritual' => ['sometimes', 'boolean'],
        ]);

        if ($request->boolean('components_set')) {
            $codes = array_intersect(['V', 'S', 'M'], $data['component_codes'] ?? []);
            $data['components'] = implode(', ', $codes) ?: null;
            if (!in_array('M', $codes, true)) $data['materials'] = null;
        }
        unset($data['components_set'], $data['component_codes']);

        if ($request->has('class_lists_set')) $data['class_lists'] = empty($data['class_lists']) ? null : $data['class_lists'];
        $data['concentration'] = $request->boolean('concentration');
        $data['ritual'] = $request->boolean('ritual');

        return $data;
    }
}
