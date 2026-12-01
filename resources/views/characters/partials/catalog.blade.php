@php($catalogReading = $available->firstWhere('id', request()->integer('catalog_spell')) ?? $available->first())
<dialog class="sb-grimoire-dialog sb-catalog-dialog" id="spell-catalog" aria-labelledby="spell-catalog-title" @if(request()->boolean('catalog')) data-auto-open @endif>
    <div class="sb-dialog-shell">
        <header class="sb-dialog-header">
            <div class="sb-grimoire-title">
                <span class="sb-grimoire-icon"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M5 5h14v14H5zM8 8h8m-8 4h8m-8 4h5"/></svg></span>
                <div class="sb-catalog-heading"><small title="{{ $character->spellListsLabel() }}">{{ $character->spellListsLabel() }}</small><h2 id="spell-catalog-title">Escolher feitiços</h2></div>
            </div>
            <form class="sb-dialog-filters" method="GET" action="{{ route('characters.show', $character) }}">
                <input type="hidden" name="catalog" value="1">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Buscar por nome..." aria-label="Buscar no catálogo">
                <input type="hidden" name="sources_set" value="1">
                <details class="sb-source-picker">
                    <summary class="sb-action sb-outline">Fontes · {{ count($activeSources) }}/{{ $collections->count() }}</summary>
                    <div class="sb-source-menu">
                        <div class="sb-source-actions">
                            <button type="button" class="sb-action sb-outline" data-sources="all">Todas</button>
                            <button type="button" class="sb-action sb-outline" data-sources="none">Nenhuma</button>
                        </div>
                        @foreach(['official' => 'Oficiais', 'partner' => 'Outros universos', 'homebrew' => 'Homebrews'] as $type => $label)
                            @php($books = $collections->filter(fn ($collection) => $collection->catalogGroup() === $type))
                            @if($books->isNotEmpty())
                                <h3>{{ $label }}</h3>
                                @foreach($books as $collection)
                                    <label class="sb-source-option"><input type="checkbox" name="sources[]" value="{{ $collection->id }}" @checked(in_array($collection->id, $activeSources, true))><span>{{ $collection->name }}</span><small>{{ $collection->spells_count }}</small></label>
                                @endforeach
                            @endif
                        @endforeach
                        <label class="sb-source-option sb-source-versions"><input type="checkbox" name="all_versions" value="1" @checked($allVersions)><span>Mostrar também versões anteriores</span></label>

                    </div>
                </details>
                <select name="level" aria-label="Círculo"><option value="">Todos os círculos</option>@for($i = 0; $i <= 9; $i++)<option value="{{ $i }}" @selected(request('level') === (string) $i)>{{ $i === 0 ? 'Truques' : $i.'º círculo' }}</option>@endfor</select>
                <select name="school" aria-label="Escola"><option value="">Todas as escolas</option>@foreach($schools as $school)<option value="{{ $school }}" @selected(request('school') === $school)>{{ $school }}</option>@endforeach</select>

            </form>
            <button class="sb-dialog-close" type="button" data-dialog-close aria-label="Fechar catálogo">×</button>
        </header>
        @if(session('status') && request()->boolean('catalog'))<p class="sb-dialog-status" role="status">{{ session('status') }}</p>@endif
        <p class="sb-dialog-feedback" role="status" hidden></p>
        <div class="sb-dialog-catalog-body">
            <div class="sb-dialog-list">
                <div class="sb-dialog-list-head"><span>{{ $available->total() }} feitiço(s) disponível(is)</span><a href="{{ route('spells.index') }}">Biblioteca</a></div>
                @forelse($available as $spell)
                    <div @class(['sb-dialog-catalog-row', 'is-selected' => $catalogReading?->id === $spell->id])>
                        <a href="{{ request()->fullUrlWithQuery(['catalog' => 1, 'catalog_spell' => $spell->id, 'spell' => null]) }}" class="sb-dialog-spell-link" @if($catalogReading?->id === $spell->id) aria-current="true" @endif>
                            @include('spells.partials.row', ['spell' => $spell])
                        </a>
                        <form method="POST" action="{{ route('characters.spells.store', $character) }}">
                            @csrf
                            <input type="hidden" name="spell_id" value="{{ $spell->id }}">
                            <input type="hidden" name="catalog" value="1">
                            <input type="hidden" name="catalog_search" value="{{ request('search') }}">
                            <button class="sb-action sb-outline sb-dialog-add" type="submit" aria-label="Adicionar {{ $spell->name }}" title="Adicionar ao grimório">+</button>
                        </form>
                    </div>
                @empty
                    <div class="sb-grimoire-empty"><p>Nenhum feitiço disponível.</p>
                        @if(!$character->effectiveSpellLists())
                            <p>Escolha as listas ao editar o personagem.</p>
                        @endif
                    </div>
                @endforelse
                @if($available->hasPages())
                    <nav class="sb-pagination" aria-label="Paginação">
                        @if($available->previousPageUrl())<a class="sb-action sb-outline" href="{{ $available->appends(['catalog' => 1, 'catalog_spell' => null])->previousPageUrl() }}">Anterior</a>@endif
                        <span>{{ $available->currentPage() }} / {{ $available->lastPage() }}</span>
                        @if($available->nextPageUrl())<a class="sb-action sb-outline" href="{{ $available->appends(['catalog' => 1, 'catalog_spell' => null])->nextPageUrl() }}">Próxima</a>@endif
                    </nav>
                @endif
            </div>
            @if($catalogReading)
                <section class="sb-dialog-preview" aria-label="Prévia do feitiço">
                    @include('spells.partials.reader', ['spell' => $catalogReading])
                    <form class="sb-reader-actions" method="POST" action="{{ route('characters.spells.store', $character) }}">
                        @csrf
                        <input type="hidden" name="spell_id" value="{{ $catalogReading->id }}">
                        <input type="hidden" name="catalog" value="1">
                        <input type="hidden" name="catalog_search" value="{{ request('search') }}">
                        <button class="sb-action" type="submit">+ Adicionar ao grimório</button>
                    </form>
                </section>
            @else
                <section class="sb-dialog-preview sb-grimoire-empty"><p>Selecione um feitiço para consultar sua descrição.</p></section>
            @endif
        </div>
    </div>
</dialog>
