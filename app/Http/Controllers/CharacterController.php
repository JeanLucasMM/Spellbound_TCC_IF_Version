<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\Spell;
use App\Models\SpellCollection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\View\View;

class CharacterController extends Controller
{
    public function index(Request $request): View
    {
        $characters = Character::where('user_id', $request->user()->id)
            ->withCount('spells')->orderBy('name')->get();

        return view('dashboard', compact('characters'));
    }

    public function create(): View
    {
        return view('characters.form', ['character' => new Character(['level' => 1])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCharacter($request);
        try {
            $character = DB::transaction(function () use ($data, $request) {
                $character = Character::create($data + ['user_id' => $request->user()->id]);
                $character->syncSpellSlots();
                return $character;
            });
        } catch (\Throwable $exception) {
            if (!empty($data['image_path'])) Storage::disk('local')->delete($data['image_path']);
            throw $exception;
        }

        return to_route('characters.show', $character)->with('status', 'Personagem criado.');
    }

    public function show(Request $request, Character $character): View
    {
        abort_unless($character->isOwnedBy($request->user()), 403);

        $character = DB::transaction(function () use ($character) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $character->syncSpellSlots();
            return $character;
        });
        $slots = $character->spellSlots()->orderBy('level')->get();
        $character->load('concentrationSpell');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'level' => ['nullable', 'integer', 'between:0,9'],
            'school' => ['nullable', 'string', 'max:50'],
            'collection' => ['nullable', 'integer'],
            'sources_set' => ['nullable', 'boolean'],
            'sources' => ['nullable', 'array', 'max:200'],
            'sources.*' => ['integer'],
            'all_versions' => ['nullable', 'boolean'],
        ]);
        $collections = SpellCollection::where(fn ($query) => $query->where('type', 'official')->orWhere('user_id', $request->user()->id))
            ->withCount('spells')->get()->sortBy('name')->values();
        $visibleIds = $collections->pluck('id')->all();
        abort_if(isset($filters['collection']) && ! $collections->contains('id', $filters['collection']), 404);

        $key = 'catalog_preferences.'.$request->user()->id;
        $preferences = $request->session()->get($key, ['sources' => null, 'all_versions' => false]);
        if ($request->boolean('sources_set')) {
            $preferences = ['sources' => array_values(array_intersect($visibleIds, $filters['sources'] ?? [])), 'all_versions' => $request->boolean('all_versions')];
            $request->session()->put($key, $preferences);
        }
        $activeSources = array_values(array_intersect($visibleIds, $preferences['sources'] ?? $visibleIds));
        $allVersions = $preferences['all_versions'];
        $preferred = $collections->firstWhere('source_code', 'XPHB');

        $spells = $character->spells()->with('collection')->orderBy('level')->orderBy('name')->get();
        $reading = $spells->firstWhere('id', $request->integer('spell')) ?? $spells->first();
        $spellList = $character->effectiveSpellLists();
        $available = Spell::whereIn('spell_collection_id', $activeSources)->forList($spellList)
            ->whereNotIn('id', $spells->pluck('id'))
            ->when(isset($filters['level']), fn ($query) => $query->where('level', $filters['level']))
            ->when(isset($filters['school']), fn ($query) => $query->where('school', $filters['school']))
            ->when(isset($filters['collection']), fn ($query) => $query->where('spell_collection_id', $filters['collection']))
            ->when(isset($filters['search']) && trim($filters['search']) !== '', fn ($query) => $query->where('name', 'like', '%'.$filters['search'].'%'));

        if (!$allVersions && !isset($filters['collection']) && $preferred && in_array($preferred->id, $activeSources, true)) {
            $otherBooks = $collections->filter(fn ($collection) => $collection->catalogGroup() === 'official' && $collection->id !== $preferred->id)->pluck('id');
            $available->where(function ($query) use ($preferred, $otherBooks, $spellList) {
                $query->whereNotIn('spell_collection_id', $otherBooks)->orWhereNotIn('name',
                    Spell::where('spell_collection_id', $preferred->id)->forList($spellList)->select('name'));
            });
        }
        $available = $available->with('collection')->orderBy('level')->orderBy('name')->orderBy('id')->paginate(12)->withQueryString();

        $loadouts = $character->loadouts()->orderBy('name')->get();
        $schools = Spell::whereIn('spell_collection_id', $visibleIds)->distinct()->orderBy('school')->pluck('school');
        return view($request->header('X-Grimoire-Fragment') === '1' ? 'characters.partials.grimoire' : 'characters.show', compact('character', 'spells', 'reading', 'collections', 'available', 'slots', 'activeSources', 'allVersions', 'loadouts', 'schools'));
    }

    public function edit(Request $request, Character $character): View
    {
        abort_unless($character->isOwnedBy($request->user()), 403);

        return view('characters.form', compact('character'));
    }

    public function update(Request $request, Character $character): RedirectResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $data = $this->validateCharacter($request);
        try {
            [$character, $previousImage] = DB::transaction(function () use ($character, $data) {
                $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
                $previousImage = $character->image_path;
                $character->update($data);
                $character->syncSpellSlots();
                return [$character, $previousImage];
            });
        } catch (\Throwable $exception) {
            if (!empty($data['image_path'])) Storage::disk('local')->delete($data['image_path']);
            throw $exception;
        }

        if ($previousImage && $previousImage !== $character->image_path) {
            Storage::disk('local')->delete($previousImage);
        }

        return to_route('characters.show', $character)->with('status', 'Personagem atualizado.');
    }

    public function destroy(Request $request, Character $character): RedirectResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $paths = DB::transaction(function () use ($character) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $paths = DB::table('character_spells')->where('character_id', $character->id)
                ->whereNotNull('image_path')->pluck('image_path')->all();
            if ($character->image_path) $paths[] = $character->image_path;
            $character->delete();
            return $paths;
        });
        Storage::disk('local')->delete($paths);

        return to_route('dashboard')->with('status', 'Personagem excluído.');
    }

    public function image(Request $request, Character $character): StreamedResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $disk = Storage::disk('local');
        abort_unless($character->image_path && $disk->exists($character->image_path), 404);

        return $disk->response($character->image_path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function validateCharacter(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'class_name' => ['required', 'string', 'max:60'],
            'spell_list_mode' => ['sometimes', 'required', Rule::in(['auto', 'selected', 'all'])],
            'spell_lists' => ['sometimes', 'array', 'max:'.count(Spell::LISTS)],
            'spell_lists.*' => ['required', 'string', 'distinct', Rule::in(array_keys(Spell::LISTS))],
            'caster_type' => ['required', Rule::in(array_keys(Character::CASTING_TYPES))],
            'casting_ability' => ['required', Rule::in(array_keys(Character::ABILITIES))],
            'casting_score' => ['required', 'integer', 'between:1,30'],
            'spell_save_dc_bonus' => ['required', 'integer', 'between:-20,20'],
            'spell_attack_bonus_extra' => ['required', 'integer', 'between:-20,20'],
            'level' => ['required', 'integer', 'between:1,20'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=4000,max_height=4000'],
            'remove_image' => ['sometimes', 'boolean'],
        ]);

        if (isset($data['spell_list_mode'])) {
            $data['spell_lists'] = match ($data['spell_list_mode']) {
                'auto' => null,
                'all' => ['all'],
                'selected' => array_values($data['spell_lists'] ?? []),
            };
        } else {
            unset($data['spell_lists']);
        }

        unset($data['image'], $data['remove_image'], $data['spell_list_mode']);

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('characters', 'local');
            abort_unless($path, 500);
            $data['image_path'] = $path;
        } elseif ($request->boolean('remove_image')) {
            $data['image_path'] = null;
        }

        return $data;
    }
}
