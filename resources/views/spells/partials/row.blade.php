<span class="sb-spell-seal">{{ $spell->level === 0 ? 'T' : $spell->level.'º' }}</span>
<span class="sb-catalog-name">
    <strong>{{ $spell->name }}</strong>
    <span class="sb-spell-meta">
        <span title="Tempo de conjuração"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>{{ $spell->casting_time }}</span>
        <span title="Alcance"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 12h16m-5-5 5 5-5 5"/></svg>{{ $spell->range }}</span>
        <span>{{ $spell->school }}</span>
        @if($spell->collection?->source_code)<span class="sb-source-code" title="{{ $spell->collection->name }}">{{ $spell->collection->source_code }}</span>@elseif($spell->collection)<span>{{ $spell->collection->name }}</span>@endif
    </span>
    @if($spell->concentration || $spell->ritual)
        <span class="sb-spell-badges">
            @if($spell->concentration)<span>Concentração</span>@endif
            @if($spell->ritual)<span>Ritual</span>@endif
        </span>
    @endif
</span>
