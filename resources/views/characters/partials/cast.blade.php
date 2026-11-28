<section class="sb-cast-panel">
    <h3>Conjurar feitiço</h3>
    @php
        $canCast = $spell->level === 0 || $spell->pivot->prepared;
        $canRitual = $spell->level > 0 && $spell->ritual && ($canCast || $character->class_name === 'Mago');
        $eligibleSlots = $slots->filter(fn ($slot) => $slot->level >= $spell->level && $slot->current > 0);
    @endphp
    @if(($canCast && ($spell->level === 0 || $eligibleSlots->isNotEmpty())) || $canRitual)
        <form method="POST" action="{{ route('characters.spells.cast', [$character, $spell]) }}" class="sb-cast-form">
            @csrf
            @if($spell->level === 0)
                <input type="hidden" name="resource" value="cantrip">
                <p>Truque · sem consumo de espaços.</p>
            @else
                @if($canCast && $eligibleSlots->isNotEmpty())
                    <label class="sb-cast-choice"><input type="radio" name="resource" value="slot" required checked> Usar espaço de magia</label>
                    <label class="sb-cast-slot-select">Círculo de conjuração
                        <select name="slot_id">
                            @foreach($eligibleSlots as $slot)
                                <option value="{{ $slot->id }}">{{ $slot->level }}º círculo{{ $slot->type === 'pact' ? ' · Pacto' : '' }} ({{ $slot->current }}/{{ $slot->maximum }})</option>
                            @endforeach
                        </select>
                    </label>
                @endif
                @if($canRitual)
                    <label class="sb-cast-choice"><input type="radio" name="resource" value="ritual" required @checked(!$canCast || $eligibleSlots->isEmpty())> Ritual · sem consumo de espaços</label>
                    <p>Adiciona 10 minutos ao tempo de conjuração.</p>
                @endif
            @endif
            @if($spell->concentration && $character->concentrationSpell)
                <label class="sb-cast-choice sb-cast-warning"><input type="checkbox" name="replace_concentration" value="1" required> Encerrar {{ $character->concentrationSpell->name }} e iniciar nova concentração.</label>
            @endif
            <div class="sb-cast-stats"><span>CD <strong>{{ $character->spellSaveDc() }}</strong></span><span>Ataque <strong>{{ sprintf('%+d', $character->spellAttackBonus()) }}</strong></span></div>
            <button type="submit" class="sb-action">Confirmar conjuração</button>
        </form>
    @elseif(!$canCast)
        <p>Prepare este feitiço antes de conjurar.</p>
    @else
        <p>Não há espaços disponíveis para este feitiço.</p>
    @endif
</section>
