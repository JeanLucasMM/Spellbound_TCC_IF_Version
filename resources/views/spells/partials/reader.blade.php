<header class="sb-reader-head">
    <span class="sb-spell-seal sb-reader-seal">{{ $spell->level === 0 ? 'T' : $spell->level.'º' }}</span>
    <div><h2>{{ $spell->name }}</h2><p>{{ $spell->level === 0 ? 'Truque' : $spell->level.'º círculo' }} de {{ mb_strtolower($spell->school) }}@if($spell->ritual) · Ritual @endif</p></div>
</header>
<dl class="sb-reader-stats">
    <div><dt>Conjuração:</dt><dd>{{ $spell->casting_time }}</dd></div>
    <div><dt>Alcance:</dt><dd>{{ $spell->range }}</dd></div>
    <div><dt>Componentes:</dt><dd>{{ $spell->components ?: '—' }}@if($spell->materials) ({{ $spell->materials }})@endif</dd></div>
    <div><dt>Duração:</dt><dd>@if($spell->concentration) Concentração, @endif{{ $spell->duration }}</dd></div>
</dl>
@php($renderer = app(\App\Services\Spells\SpellStructuredContentRenderer::class))
<div class="sb-reader-copy">
    @if($spell->description_data)
        {!! $renderer->render($spell->description_data, $spell->description) !!}
    @else
        <p class="sb-description">{{ $spell->description }}</p>
    @endif
    @if($spell->higher_levels || $spell->higher_level_data)
        <p class="sb-spell-subheading"><strong>{{ $spell->level === 0 ? 'Aprimoramento do truque' : 'Em círculos superiores' }}</strong></p>
        @if($spell->higher_level_data)
            {!! $renderer->render($spell->higher_level_data, $spell->higher_levels, true) !!}
        @else
            <p class="sb-description">{{ $spell->higher_levels }}</p>
        @endif
    @endif
</div>

@if($spell->collection?->source_code)
    <p class="sb-reader-source">{{ $spell->collection->name }} ({{ $spell->collection->source_code }})@if($spell->source_page) · p. {{ $spell->source_page }}@endif</p>
@endif
