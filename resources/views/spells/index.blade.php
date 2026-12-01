<x-app-layout>
    <link rel="stylesheet" href="{{ asset('css/spellbound-library.css') }}?v=1016">
    <div class="sb-library-page">
        <header class="sb-section-header sb-library-header">
            <div class="sb-library-heading"><span class="sb-library-mark" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M12 6c-3-2-6-2-9-1v14c3-1 6-1 9 1 3-2 6-2 9-1V5c-3-1-6-1-9 1Zm0 0v14M6 9l3 1m-3 3 3 1m6-4 3-1m-3 5 3-1"/></svg></span><h1>Feitiços</h1></div>
        </header>
        @if(session('status'))
            <p class="sb-status sb-library-notice" role="status">{{ session('status') }}</p>
        @endif
        @if($errors->any())
            <div class="sb-notice sb-library-notice" role="alert">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif
        <div class="sb-library">
            <aside class="sb-panel sb-collections" aria-label="Coleções de feitiços">
                <div class="sb-library-sidebar-head"><h2>Coleções</h2><button type="button" class="sb-action sb-outline" data-library-open="collection-create" title="Nova coleção homebrew">+ Nova coleção</button></div>
                <div class="sb-library-sources">
                    @foreach(['homebrew' => 'Homebrews', 'official' => 'Oficiais', 'partner' => 'Outros universos'] as $type => $label)
                        <details class="sb-library-source-group" @if($type === 'homebrew' || $selected?->catalogGroup() === $type) open @endif>
                            <summary><span>{{ $label }}</span><span class="sb-library-group-count">{{ $collections->filter(fn ($collection) => $collection->catalogGroup() === $type)->count() }}</span><span class="sb-chevron" aria-hidden="true">⌄</span></summary>
                            @forelse($collections->filter(fn ($collection) => $collection->catalogGroup() === $type) as $collection)
                                <a @class(['sb-collection-link', 'is-selected' => $selected?->id === $collection->id]) href="{{ route('spells.index', ['collection' => $collection->id]) }}" @if($selected?->id === $collection->id) aria-current="page" @endif>
                                    <span>{{ $collection->name }}</span><small>{{ $collection->spells_count }}</small>
                                </a>
                            @empty
                                <p class="sb-muted sb-small sb-library-source-empty">{{ $type === 'homebrew' ? 'Nenhuma coleção criada.' : 'Nenhuma fonte importada.' }}</p>
                            @endforelse
                        </details>
                    @endforeach
                </div>
            </aside>
            <section class="sb-panel sb-spells sb-catalog-panel">
            @if($selected)
                <div class="sb-list-heading sb-library-collection-heading">
                    <div class="sb-library-collection-title"><span class="sb-small sb-muted">{{ ['homebrew' => 'Homebrews', 'official' => 'Oficiais', 'partner' => 'Outros universos'][$selected->catalogGroup()] }} · {{ $selected->spells_count }} feitiço(s)</span><h2>{{ $selected->name }}</h2></div>
                    @if($selected->isOwnedBy(auth()->user()))
                        <div class="sb-actions sb-library-collection-actions">
                            <button type="button" class="sb-action sb-outline sb-library-config" data-library-open="collection-settings" aria-label="Configurar coleção" title="Configurar coleção"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="12" cy="12" r="3"/><path d="m10 3-.5 3-2 1-3-.9L3 9l2.3 2v2L3 15l1.5 2.9 3-.9 2 1 .5 3h4l.5-3 2-1 3 .9L21 15l-2.3-2v-2L21 9l-1.5-2.9-3 .9-2-1L14 3Z"/></svg></button>
                            <a class="sb-action" href="{{ route('spells.create', ['collection' => $selected->id]) }}">+ Novo feitiço</a>
                        </div>
                    @endif
                </div>
                <form class="sb-filters" method="GET" action="{{ route('spells.index') }}">
                    <input type="hidden" name="collection" value="{{ $selected->id }}">
                    <div class="sb-field"><label for="search">Buscar</label><input id="search" name="search" value="{{ request('search') }}" placeholder="Nome do feitiço"></div>
                    <div class="sb-field"><label for="filter_level">Círculo</label><select id="filter_level" name="level"><option value="">Todos</option>@for($i = 0; $i <= 9; $i++)<option value="{{ $i }}" @selected((string) request('level') === (string) $i)>{{ $i === 0 ? 'Truque' : $i.'º círculo' }}</option>@endfor</select></div>
                    <div class="sb-field"><label for="filter_school">Escola</label><select id="filter_school" name="school"><option value="">Todas</option>@foreach($schools as $school)<option @selected(request('school') === $school)>{{ $school }}</option>@endforeach</select></div>
                    <div class="sb-field"><label for="filter_list">Lista de feitiços</label><select id="filter_list" name="spell_list">
                        <option value="all">Todas</option>
                        @foreach(\App\Models\Spell::LISTS as $code => $label)
                            <option value="{{ $code }}" @selected(request('spell_list') === $code)>{{ $label }}</option>
                        @endforeach
                    </select></div>
                </form>
                <div class="sb-catalog">
                    <div class="sb-catalog-list">
                        @forelse($spells->groupBy('level') as $level => $group)
                            <details class="sb-circle-group" open>
                                <summary><span>{{ $level === 0 ? 'Truques' : $level.'º círculo' }}</span><small>{{ $group->count() }}</small><span class="sb-chevron">⌄</span></summary>
                                @foreach($group as $spell)
                                    <a href="{{ route('spells.index', array_merge(request()->query(), ['collection' => $selected->id, 'spell' => $spell->id])) }}#spell-reader" @class(['sb-catalog-row', 'is-selected' => $reading?->id === $spell->id]) @if($reading?->id === $spell->id) aria-current="true" @endif>
                                        @include('spells.partials.row', ['spell' => $spell])
                                    </a>
                                @endforeach
                            </details>
                        @empty
                            <div class="sb-empty sb-library-empty">
                                @if($selected->isOwnedBy(auth()->user()) && $selected->spells_count === 0)
                                    <p>Esta coleção ainda não possui feitiços.</p>
                                    <a class="sb-action sb-outline" href="{{ route('spells.create', ['collection' => $selected->id]) }}">+ Criar primeiro feitiço</a>
                                @else
                                    <p>Nenhum feitiço encontrado.</p>
                                @endif
                            </div>
                        @endforelse
                    </div>
                    @if($reading)
                        <section class="sb-reader" id="spell-reader" aria-label="Detalhes do feitiço">
                            @include('spells.partials.reader', ['spell' => $reading])
                            @if($selected->isOwnedBy(auth()->user()))
                                <div class="sb-actions sb-reader-actions">
                                    <a class="sb-action sb-outline" href="{{ route('spells.edit', $reading) }}">Editar</a>
                                    <form method="POST" action="{{ route('spells.destroy', $reading) }}" onsubmit="return confirm('Excluir este feitiço? Ele também será removido dos grimórios que o utilizam.')">
                                        @csrf @method('DELETE')
                                        <button class="sb-action sb-danger" type="submit">Excluir</button>
                                    </form>
                                </div>
                            @endif
                        </section>
                    @endif
                </div>
                @if($spells->hasPages())
                    <nav class="sb-pagination" aria-label="Paginação">
                        @if($spells->previousPageUrl())<a class="sb-action sb-outline" href="{{ $spells->previousPageUrl() }}">Anterior</a>@endif
                        <span>Página {{ $spells->currentPage() }} de {{ $spells->lastPage() }}</span>
                        @if($spells->nextPageUrl())<a class="sb-action sb-outline" href="{{ $spells->nextPageUrl() }}">Próxima</a>@endif
                    </nav>
                @endif
            @else
                <div class="sb-empty sb-library-empty"><h2>Biblioteca</h2><p>Crie uma coleção para organizar seus feitiços personalizados.</p><button type="button" class="sb-action" data-library-open="collection-create">+ Nova coleção</button></div>
            @endif
        </section>
    </div>
    @include('spells.partials.collection-dialogs')
    </div>
    <script src="{{ asset('js/spellbound-library.js') }}?v=1016" defer></script>
</x-app-layout>
