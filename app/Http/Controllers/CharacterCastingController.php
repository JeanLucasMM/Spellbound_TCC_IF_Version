<?php

namespace App\Http\Controllers;

use App\Models\Character;
use App\Models\Spell;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CharacterCastingController extends Controller
{
    public function updateSlot(Request $request, Character $character): RedirectResponse|JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $data = $request->validate([
            'slot_id' => ['required', 'integer'],
            'current' => ['required', 'integer', 'min:0'],
        ]);

        DB::transaction(function () use ($character, $data) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $character->syncSpellSlots();
            $slot = $character->spellSlots()->findOrFail($data['slot_id']);
            if ($data['current'] > $slot->maximum) {
                throw ValidationException::withMessages(['current' => 'Quantidade de espaços inválida.']);
            }
            $slot->update(['current' => $data['current']]);
        });

        if ($request->expectsJson()) return response()->json(['message' => 'Espaços atualizados.']);
        return to_route('characters.show', $character);
    }

    public function configure(Request $request, Character $character): RedirectResponse|JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $data = $request->validate([
            'maximum' => ['required', 'array', 'size:9'],
            'maximum.*' => ['required', 'integer', 'between:0,20'],
        ]);
        ksort($data['maximum']);
        abort_unless(array_keys($data['maximum']) === range(1, 9), 422);

        DB::transaction(function () use ($character, $data) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            abort_unless($character->caster_type === 'custom', 422);
            foreach ($data['maximum'] as $level => $maximum) {
                $slot = $character->spellSlots()->firstOrNew(['type' => 'spell', 'level' => $level]);
                if ($maximum == 0) {
                    if ($slot->exists) $slot->delete();
                    continue;
                }
                $current = $slot->exists
                    ? min($maximum, $slot->current + max(0, $maximum - $slot->maximum))
                    : $maximum;
                $slot->fill(['maximum' => $maximum, 'current' => $current])->save();
            }
        });

        if ($request->expectsJson()) return response()->json(['message' => 'Espaços configurados.']);
        return to_route('characters.show', $character)->with('status', 'Espaços configurados.');
    }

    public function rest(Request $request, Character $character): RedirectResponse|JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $data = $request->validate(['type' => ['required', 'in:short,long']]);

        DB::transaction(function () use ($character, $data) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $character->syncSpellSlots();
            $character->spellSlots()
                ->when($data['type'] === 'short', fn ($query) => $query->where('type', 'pact'))
                ->update(['current' => DB::raw('maximum')]);
            DB::table('character_spells')->where('character_id', $character->id)
                ->whereIn('free_casts_recovery', $data['type'] === 'short' ? ['short_rest'] : ['short_rest', 'long_rest', 'day'])
                ->update(['free_casts_current' => DB::raw('free_casts_max')]);
        });

        if ($request->expectsJson()) return response()->json(['message' => $data['type'] === 'short' ? 'Descanso curto concluído.' : 'Descanso longo concluído.']);
        return to_route('characters.show', $character)->with('status', $data['type'] === 'short' ? 'Descanso curto concluído.' : 'Descanso longo concluído.');
    }

    public function cast(Request $request, Character $character, Spell $spell): RedirectResponse|JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        $data = $request->validate([
            'resource' => ['required', 'in:slot,cantrip,ritual,free,none'],
            'slot_id' => ['nullable', 'integer'],
            'replace_concentration' => ['sometimes', 'boolean'],
        ]);

        $level = DB::transaction(function () use ($character, $spell, $data) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $spell = $character->spells()->where('spells.id', $spell->id)->firstOrFail();
            $character->syncSpellSlots();
            $resource = $data['resource'];
            $ritualFromBook = $resource === 'ritual' && $spell->ritual && $character->class_name === 'Mago';
            if ($spell->level > 0 && !$spell->pivot->prepared && !$spell->pivot->always_prepared && !$ritualFromBook && !in_array($resource, ['free', 'none'], true)) {
                throw ValidationException::withMessages(['spell' => 'Prepare o feitiço antes de conjurar.']);
            }
            if (($spell->level === 0 && $resource !== 'cantrip') || ($spell->level > 0 && $resource === 'cantrip') || ($resource === 'ritual' && !$spell->ritual)) {
                throw ValidationException::withMessages(['resource' => 'Modo de conjuração inválido.']);
            }
            if ($resource === 'free' && $spell->pivot->free_casts_current < 1) {
                throw ValidationException::withMessages(['resource' => 'Não há usos gratuitos disponíveis.']);
            }
            if ($resource === 'none' && !$spell->pivot->cast_without_slot) {
                throw ValidationException::withMessages(['resource' => 'Conjuração sem espaço não configurada.']);
            }
            if ($spell->concentration && $character->concentration_spell_id && empty($data['replace_concentration'])) {
                throw ValidationException::withMessages(['concentration' => 'Confirme a substituição da concentração atual.']);
            }

            $level = $spell->level;
            if ($resource === 'slot') {
                $slot = $character->spellSlots()->find($data['slot_id'] ?? 0);
                if (!$slot || $slot->level < $spell->level || $slot->current < 1) {
                    throw ValidationException::withMessages(['slot' => 'Não há espaço de magia válido disponível.']);
                }
                $slot->decrement('current');
                $level = $slot->level;
            }
            if ($resource === 'free') {
                $character->spells()->updateExistingPivot($spell->id, ['free_casts_current' => $spell->pivot->free_casts_current - 1]);
            }
            if ($spell->concentration) {
                $character->concentration_spell_id = $spell->id;
                $character->save();
            }
            return $level;
        });

        if ($request->expectsJson()) return response()->json(['message' => $spell->name.' conjurado'.($level > 0 ? ' no '.$level.'º círculo.' : '.')]);
        return to_route('characters.show', $character)->with('status', $spell->name.' conjurado'.($level > 0 ? ' no '.$level.'º círculo.' : '.'));
    }

    public function stopConcentration(Request $request, Character $character): RedirectResponse|JsonResponse
    {
        abort_unless($character->isOwnedBy($request->user()), 403);
        DB::transaction(function () use ($character) {
            $character = Character::whereKey($character->id)->lockForUpdate()->firstOrFail();
            $character->concentration_spell_id = null;
            $character->save();
        });
        if ($request->expectsJson()) return response()->json(['message' => 'Concentração encerrada.']);
        return to_route('characters.show', $character)->with('status', 'Concentração encerrada.');
    }
}
