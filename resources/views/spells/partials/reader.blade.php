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
<div class="sb-reader-copy">
    <p class="sb-description">{{ $spell->description }}</p>
    @if($spell->higher_levels)<p class="sb-description"><strong>Em círculos superiores.</strong> {{ $spell->higher_levels }}</p>@endif
</div>
