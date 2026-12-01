<div class="sb-grimoire-row" data-grimoire-row data-spell-id="{{ $spell->id }}" data-prepared="{{ $spell->level == 0 || $spell->pivot->prepared ? '1' : '0' }}" data-search="{{ $spell->name }} {{ $spell->school }}">
    <a class="sb-grimoire-seal" href="{{ route('characters.show', ['character' => $character, 'spell' => $spell->id]) }}" aria-label="Ler {{ $spell->name }}">
        @include('characters.partials.spell-image')
    </a>
    <div class="sb-grimoire-row-info">
        <div class="sb-grimoire-row-name">
            <a href="{{ route('characters.show', ['character' => $character, 'spell' => $spell->id]) }}">{{ $spell->name }}</a>
            <button type="button" class="sb-note-toggle" data-note-toggle aria-label="Anotar neste feitiço" title="Anotar neste feitiço" aria-expanded="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L9 17l-4 1 1-4L16.5 3.5Z"/></svg></button>
            @if($spell->level > 0 && !$spell->pivot->always_prepared)
                <form method="POST" action="{{ route('characters.spells.update', [$character, $spell]) }}">
                    @csrf @method('PATCH')
                    <input type="hidden" name="prepared" value="{{ $spell->pivot->prepared ? 0 : 1 }}">
                    <input type="hidden" name="from_list" value="1">
                    <button type="submit" @class(['sb-prepare-pill', 'is-prepared' => $spell->pivot->prepared]) title="{{ $spell->pivot->prepared ? 'Despreparar' : 'Preparar' }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 4h10v16l-5-3-5 3V4Z"/>@if($spell->pivot->prepared)<path d="m9 10 2 2 4-4"/>@endif</svg>{{ $spell->pivot->prepared ? 'Preparado' : 'Preparar' }}</button>
                </form>
            @endif
            @if($spell->pivot->always_prepared)
                <span class="sb-magic-tag ritual">Sempre preparado</span>
            @endif
            @if($spell->pivot->free_casts_max)
                <span class="sb-magic-tag ritual">Usos {{ $spell->pivot->free_casts_current }}/{{ $spell->pivot->free_casts_max }}</span>
            @endif
            @if($spell->concentration)
                <span class="sb-magic-tag concentration">{{ (int) $character->concentration_spell_id === (int) $spell->id ? 'Concentrando' : 'Concentração' }}</span>
            @endif
            @if($spell->ritual)<span class="sb-magic-tag ritual">Ritual</span>@endif
        </div>
        <p>{{ $spell->school }} · {{ $spell->collection->name }}</p>
        <div class="sb-spell-meta">
            <span title="Tempo de conjuração"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="8"/><path d="M12 7v5l3 2"/></svg>{{ $spell->casting_time }}</span>
            <span title="Alcance"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 12h14m-4-5 5 5-5 5"/></svg>{{ $spell->range }}</span>
            <span title="Duração"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M6 3h12M6 21h12M7 3v4l5 5-5 5v4m10-18v4l-5 5 5 5v4"/></svg>{{ $spell->duration }}</span>
        </div>
        <button type="button" class="sb-note-preview" data-note-toggle data-note-preview @if(!$spell->pivot->personal_notes) hidden @endif>{{ $spell->pivot->personal_notes }}</button>
        <div class="sb-quick-note" data-note-editor hidden>
            @include('characters.partials.notes')
        </div>
    </div>
    <div class="sb-spell-row-actions">
        <a class="sb-action sb-cast-action" href="{{ route('characters.show', ['character' => $character, 'spell' => $spell->id, 'cast' => 1]) }}">✦ Conjurar</a>
        <a class="sb-action sb-outline sb-read-action" href="{{ route('characters.show', ['character' => $character, 'spell' => $spell->id]) }}" title="Ler feitiço"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 4h14v16H5zM8 8h8m-8 4h8m-8 4h5"/></svg><span>Ler feitiço</span></a>
    </div>
</div>
