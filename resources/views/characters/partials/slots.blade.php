<div class="sb-slot-section">
    <div class="sb-slot-strip">
        <div class="sb-slot-bank">
            <span class="sb-slot-heading">{{ $character->caster_type === 'pact' ? 'Magia de pacto' : 'Espaços de magia' }}</span>
            <div class="sb-slot-groups">
                @foreach(['spell' => 'Espaços de magia', 'pact' => 'Magia de pacto'] as $type => $label)
                    @if($slots->where('type', $type)->isNotEmpty())
                        <div @class(['sb-slots-row', 'is-pact' => $type === 'pact']) aria-label="{{ $label }}">
                            @foreach($slots->where('type', $type) as $slot)
                                <div class="sb-slot" title="{{ $label }} · {{ $slot->level }}º círculo">
                                    <span class="sb-slot-label">{{ $slot->level }}º</span>
                                    <form class="sb-slot-pips" method="POST" action="{{ route('characters.slots.update', $character) }}">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="slot_id" value="{{ $slot->id }}">
                                        @for($pip = 1; $pip <= $slot->maximum; $pip++)
                                            <button type="submit" name="current" value="{{ $pip <= $slot->current ? $pip - 1 : $pip }}" @class(['sb-slot-pip', 'is-filled' => $pip <= $slot->current]) aria-label="{{ $slot->level }}º círculo: ajustar para {{ $pip <= $slot->current ? $pip - 1 : $pip }} espaços disponíveis" title="{{ $pip <= $slot->current ? 'Gastar' : 'Restaurar' }}"></button>
                                        @endfor
                                    </form>
                                    <strong>{{ $slot->current }}/{{ $slot->maximum }}</strong>
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endforeach
                @if($slots->isEmpty())
                    <p class="sb-slots-empty">Nenhum espaço de magia disponível para esta progressão.</p>
                @endif
            </div>
        </div>
        <div class="sb-rest-actions">
            @if($character->caster_type === 'custom')
                <button type="button" class="sb-action sb-outline" data-dialog-open="custom-slots">Configurar espaços</button>
            @endif
            <form method="POST" action="{{ route('characters.rest', $character) }}" onsubmit="return confirm('Realizar descanso curto?')">
                @csrf
                <input type="hidden" name="type" value="short">
                <button type="submit" class="sb-action sb-outline" title="Recupera espaços de pacto">☾ Descanso curto</button>
            </form>
            <form method="POST" action="{{ route('characters.rest', $character) }}" onsubmit="return confirm('Realizar descanso longo?')">
                @csrf
                <input type="hidden" name="type" value="long">
                <button type="submit" class="sb-action sb-outline" title="Recupera todos os espaços">☀ Descanso longo</button>
            </form>
        </div>
    </div>
    @if($character->concentrationSpell)
        <div class="sb-concentration-bar">
            <span><strong>Concentrando em:</strong> {{ $character->concentrationSpell->name }}</span>
            <form method="POST" action="{{ route('characters.concentration.destroy', $character) }}">
                @csrf @method('DELETE')
                <button type="submit" class="sb-action sb-outline">Encerrar concentração</button>
            </form>
        </div>
    @endif
</div>
