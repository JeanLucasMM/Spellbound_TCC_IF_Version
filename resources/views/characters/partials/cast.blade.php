@php
    $canCast = $spell->level === 0 || $spell->pivot->prepared;
    $canRitual = $spell->level > 0 && $spell->ritual && ($canCast || $character->class_name === 'Mago');
    $eligibleSlots = $slots->filter(fn ($slot) => $slot->level >= $spell->level && $slot->current > 0);
    $hasSlots = $spell->level > 0 && $canCast && $eligibleSlots->isNotEmpty();
    $allowed = $spell->level === 0 || $hasSlots || $canRitual;
@endphp
<dialog class="sb-grimoire-dialog sb-cast-dialog" id="spell-cast" data-spell="{{ $spell->id }}" @if(request()->boolean('cast')) data-auto-open @endif aria-label="Conjurar {{ $spell->name }}">
    <form method="POST" action="{{ route('characters.spells.cast', [$character, $spell]) }}" class="sb-cast-shell" data-cast-form>
        @csrf
        <header class="sb-cast-header">
            <span class="sb-cast-seal">@include('characters.partials.spell-image')</span>
            <div><small>Conjuração</small><h2>{{ $spell->name }}</h2><p>{{ $spell->level === 0 ? 'Truque' : $spell->level.'º círculo' }} · {{ $spell->school }}</p></div>
            <button type="button" class="sb-dialog-close" data-dialog-close aria-label="Fechar">×</button>
        </header>
        <p class="sb-dialog-feedback" role="status" hidden></p>
        <div class="sb-cast-body">
            <h4>Conjurar como</h4>
            <div class="sb-cast-profile"><span><strong>{{ $character->class_name }}</strong><small>Ataque {{ sprintf('%+d', $character->spellAttackBonus()) }}</small></span><span>CD <b>{{ $character->spellSaveDc() }}</b></span></div>
            @if($spell->level === 0)
                <input type="hidden" name="resource" value="cantrip">
                <p class="sb-cast-free">✦ Truque · nenhum espaço consumido</p>
            @else
                <h4>Recurso</h4>
                <input type="hidden" name="resource" value="{{ $hasSlots ? 'slot' : 'ritual' }}" data-cast-resource>
                <input type="hidden" name="slot_id" value="{{ $hasSlots ? $eligibleSlots->first()->id : '' }}" data-cast-slot>
                @foreach(['spell' => 'Espaços de magia', 'pact' => 'Pacto'] as $type => $label)
                    @if($hasSlots && $eligibleSlots->where('type', $type)->isNotEmpty())
                        <p>{{ $label }}</p>
                        <div class="sb-cast-options">
                            @foreach($eligibleSlots->where('type', $type) as $slot)
                                <button type="button" class="sb-cast-option" data-resource="slot" data-slot="{{ $slot->id }}" data-level="{{ $slot->level }}" aria-pressed="{{ $slot->id === $eligibleSlots->first()->id ? 'true' : 'false' }}"><strong>{{ $slot->level }}º</strong><span>{{ $slot->current }}/{{ $slot->maximum }}</span></button>
                            @endforeach
                        </div>
                    @endif
                @endforeach
                @if($canRitual)
                    <button type="button" class="sb-cast-option" data-resource="ritual" data-level="{{ $spell->level }}" aria-pressed="{{ $hasSlots ? 'false' : 'true' }}">Ritual · sem gastar espaço</button>
                @endif
                @if(!$allowed)
                    <p class="sb-cast-free">{{ $canCast ? 'Não há espaços disponíveis.' : 'Prepare este feitiço antes de conjurar.' }}</p>
                @endif
                @if($spell->higher_levels)
                    <div class="sb-cast-upcast" data-upcast data-base-level="{{ $spell->level }}" hidden><b>Em círculos superiores</b><p>{{ $spell->higher_levels }}</p></div>
                @endif
            @endif
            @if($spell->concentration && $character->concentrationSpell)
                <label class="sb-cast-warning"><input type="checkbox" name="replace_concentration" value="1" required> Substituir a concentração em {{ $character->concentrationSpell->name }}.</label>
            @endif
        </div>
        <footer class="sb-cast-footer"><button type="button" class="sb-action sb-outline" data-dialog-close>Cancelar</button><button type="submit" class="sb-action" @disabled(!$allowed)>Conjurar ↗</button></footer>
    </form>
</dialog>
