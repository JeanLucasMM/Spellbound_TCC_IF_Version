<x-app-layout>
    @if(session('status'))<p class="sb-status" role="status">{{ session('status') }}</p>@endif
    @if($errors->any())<div class="sb-notice" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
    <section class="sb-panel sb-grimoire">
        <header class="sb-grimoire-head">
            <div class="sb-grimoire-top">
                <div class="sb-grimoire-title">
                    <span class="sb-grimoire-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6c-3-2.5-6-3-10-2v15c4-1 7-.5 10 2 3-2.5 6-3 10-2V4c-4-1-7-.5-10 2Zm0 0v15M5 8c1.5-.1 3 .3 4 1M5 12c1.5-.1 3 .3 4 1M15 9c1-.7 2.5-1.1 4-1M15 13c1-.7 2.5-1.1 4-1"/></svg></span>
                    <h1>Meu Grimório</h1>
                </div>
                <div class="sb-actions">
                    <a class="sb-action sb-outline sb-hero-edit" href="{{ route('characters.edit', $character) }}" aria-label="Editar personagem" title="Editar personagem"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m15 5 4 4M4 20l4-1 12-12a2.8 2.8 0 0 0-4-4L4 15l-1 5Z"/></svg></a>
                    <a class="sb-action sb-outline" href="{{ route('dashboard') }}">Voltar</a>
                    <a class="sb-action" href="#add-spell">+ Feitiço</a>
                </div>
            </div>
            <div class="sb-grimoire-identity">
                @include('characters.partials.portrait')
                <div class="sb-hero-name">
                    <strong>{{ $character->name }}</strong>
                    <p>{{ $character->class_name }} · {{ $character->castingType() }}</p>
                </div>
                <span class="sb-hero-level">Nv. {{ $character->level }}</span>
                <div class="sb-casting-stats sb-grimoire-stats">
                    <div><span>Proficiência</span><strong>{{ sprintf('%+d', $character->proficiencyBonus()) }}</strong></div>
                    <div><span>CD</span><strong>{{ $character->spellSaveDc() }}</strong></div>
                    <div><span>Ataque mágico</span><strong>{{ sprintf('%+d', $character->spellAttackBonus()) }}</strong></div>
                </div>
                <div class="sb-hero-counts">
                    <div><strong>{{ $spells->count() }}</strong><span>Feitiços</span></div>
                    <div><strong>{{ $spells->filter(fn ($spell) => $spell->pivot->prepared)->count() }}</strong><span>Preparados</span></div>
                </div>
            </div>
        </header>
        <div class="sb-catalog">
            <div class="sb-catalog-list">
                @forelse($spells->groupBy('level') as $level => $group)
                    <details class="sb-circle-group" open>
                        <summary><span>{{ $level === 0 ? 'Truques' : $level.'º círculo' }}</span><small>{{ $group->count() }}</small><span class="sb-chevron">⌄</span></summary>
                        @foreach($group as $spell)
                            <a href="{{ route('characters.show', ['character' => $character, 'spell' => $spell->id]) }}#spell-reader" @class(['sb-catalog-row', 'is-selected' => $reading?->id === $spell->id])>
                                @include('spells.partials.row', ['spell' => $spell])
                                @if($spell->pivot->prepared)<span class="sb-prepared" title="Preparado" aria-label="Preparado">✓</span>@endif
                            </a>
                        @endforeach
                    </details>
                @empty
                    <div class="sb-empty"><p>Seu grimório está vazio.</p></div>
                @endforelse
            </div>
            @if($reading)
                <section class="sb-reader" id="spell-reader" aria-label="Detalhes do feitiço">
                    @include('spells.partials.reader', ['spell' => $reading])
                    <div class="sb-actions sb-reader-actions">
                        @if($reading->level > 0)
                            <form method="POST" action="{{ route('characters.spells.update', [$character, $reading]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="prepared" value="{{ $reading->pivot->prepared ? 0 : 1 }}">
                                <button class="sb-action" type="submit">{{ $reading->pivot->prepared ? 'Despreparar' : 'Preparar' }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('characters.spells.destroy', [$character, $reading]) }}" onsubmit="return confirm('Remover do grimório? O feitiço continuará na biblioteca.')">
                            @csrf @method('DELETE')
                            <button class="sb-action sb-outline" type="submit">Remover</button>
                        </form>
                    </div>
                </section>
            @endif
        </div>
    </section>
    <section class="sb-panel sb-add-spells" id="add-spell">
        <div class="sb-list-heading"><h2>Adicionar feitiços</h2><a class="sb-action sb-outline" href="{{ route('spells.index') }}">Biblioteca</a></div>
        <form class="sb-add-filter" method="GET" action="{{ route('characters.show', $character) }}#add-spell">
            <div class="sb-field"><label for="search">Buscar</label><input id="search" name="search" value="{{ request('search') }}" placeholder="Nome do feitiço"></div>
            <div class="sb-field"><label for="collection">Coleção</label><select id="collection" name="collection"><option value="">Todas</option>@foreach($collections as $collection)<option value="{{ $collection->id }}" @selected((string) request('collection') === (string) $collection->id)>{{ $collection->name }}</option>@endforeach</select></div>
            <button class="sb-action sb-outline" type="submit">Filtrar</button>
        </form>
        @forelse($available as $spell)
            <div class="sb-available-row">
                @include('spells.partials.row', ['spell' => $spell])
                <small class="sb-muted">{{ $spell->collection->name }}</small>
                <form method="POST" action="{{ route('characters.spells.store', $character) }}">
                    @csrf
                    <input type="hidden" name="spell_id" value="{{ $spell->id }}">
                    <button class="sb-action sb-outline" type="submit" aria-label="Adicionar {{ $spell->name }}">+</button>
                </form>
            </div>
        @empty
            <p class="sb-muted">Nenhum feitiço disponível.</p>
        @endforelse
        @if($available->hasPages())
            <nav class="sb-pagination" aria-label="Paginação">
                @if($available->previousPageUrl())<a class="sb-action sb-outline" href="{{ $available->previousPageUrl() }}#add-spell">Anterior</a>@endif
                <span>Página {{ $available->currentPage() }} de {{ $available->lastPage() }}</span>
                @if($available->nextPageUrl())<a class="sb-action sb-outline" href="{{ $available->nextPageUrl() }}#add-spell">Próxima</a>@endif
            </nav>
        @endif
    </section>
</x-app-layout>
