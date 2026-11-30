<header class="sb-reader-head">
    <div><h2>{{ $spell->name }}</h2><p>{{ $spell->level === 0 ? 'Truque' : $spell->level.'º círculo' }} ({{ $spell->school }}){{ $spell->ritual ? ' · Ritual' : '' }}</p></div>
    @if($spell->collection)
    <span class="sb-reader-source">
        {{ $spell->collection->name }}
        @if($spell->collection->source_code)
            ({{ $spell->collection->source_code }})
        @endif
        @if($spell->source_page)
            · p. {{ $spell->source_page }}
        @endif
    </span>
@endif 
</header>
<dl class="sb-reader-stats">
    <div><dt>Conjuração:</dt><dd>{{ $spell->casting_time }}</dd></div>
    <div><dt>Alcance:</dt><dd>{{ $spell->range }}</dd></div>
    <div><dt>Componentes:</dt><dd>{{ $spell->components ?: '—' }}{{ $spell->materials ? ' ('.$spell->materials.')' : '' }}</dd></div>
    <div><dt>Duração:</dt><dd>{{ $spell->duration }}{{ $spell->concentration && !str_contains(mb_strtolower($spell->duration), 'concentração') ? ' (Concentração)' : '' }}</dd></div>
</dl>
@php($renderer = app(\App\Services\Spells\SpellStructuredContentRenderer::class))
<div class="sb-reader-copy">
    {!! $renderer->render($spell->description_data, $spell->description) !!}
    @if($spell->higher_levels || $spell->higher_level_data)
        <p class="sb-spell-subheading"><strong>{{ $spell->level === 0 ? 'Aprimoramento do truque' : 'Em círculos superiores' }}</strong></p>
        {!! $renderer->render($spell->higher_level_data, $spell->higher_levels, true) !!}
    @endif
</div>
