<x-app-layout>
    <header class="sb-section-header">
        <div><h1>Feitiços</h1><p>Biblioteca de magias</p></div>
        @if($collections->contains(fn ($collection) => $collection->isOwnedBy(auth()->user())))
            <a class="sb-action" href="{{ route('spells.create', $selected?->isOwnedBy(auth()->user()) ? ['collection' => $selected->id] : []) }}">+ Novo feitiço</a>
        @endif
    </header>
    @if(session('status')) <p class="sb-status" role="status">{{ session('status') }}</p> @endif
    @if($errors->any())
        <div class="sb-notice" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
    @endif
    <div class="sb-library">
        <aside class="sb-panel sb-collections">
            <h2>Coleções</h2>
            @foreach(['official' => 'Oficiais', 'partner' => 'Outros universos', 'homebrew' => 'Homebrews'] as $type => $label)
                <h3>{{ $label }}</h3>
                @forelse($collections->filter(fn ($collection) => $collection->catalogGroup() === $type) as $collection)
                    <a @class(['sb-collection-link', 'is-selected' => $selected?->id === $collection->id]) href="{{ route('spells.index', ['collection' => $collection->id]) }}">
                        <span>{{ $collection->name }}</span><small>{{ $collection->spells_count }}</small>
                    </a>
                @empty
                    <p class="sb-muted sb-small">{{ $type === 'homebrew' ? 'Nenhuma coleção criada.' : 'Nenhuma fonte importada.' }}</p>
                @endforelse
            @endforeach
            <details class="sb-collection-add" @if($collections->isEmpty()) open @endif>
                <summary class="sb-action sb-outline">+ Nova coleção</summary>
                <form class="sb-form sb-delete-form" method="POST" action="{{ route('spell-collections.store') }}">
                    @csrf
                    <div class="sb-field"><label for="collection_name">Nome da coleção</label><input id="collection_name" name="name" required maxlength="100" placeholder="Campanha do Jean"></div>
                    <button class="sb-action" type="submit">Criar coleção</button>
                </form>
            </details>
        </aside>
        <section class="sb-panel sb-spells sb-catalog-panel">
            @if($selected)
                <div class="sb-list-heading">
                    <div><span class="sb-small sb-muted">{{ ['homebrew' => 'Homebrews', 'official' => 'Oficiais', 'partner' => 'Outros universos'][$selected->catalogGroup()] }}</span><h2>{{ $selected->name }}</h2></div>
                    @if($selected->isOwnedBy(auth()->user()))
                        <details class="sb-collection-options">
                            <summary class="sb-action sb-outline">Configurar</summary>
                            <form method="POST" action="{{ route('spell-collections.update', $selected) }}" class="sb-form sb-delete-form">
                                @csrf @method('PATCH')
                                <div class="sb-field"><label for="rename_collection">Nome</label><input id="rename_collection" name="name" value="{{ $selected->name }}" required maxlength="100"></div>
                                <button class="sb-action" type="submit">Renomear</button>
                            </form>
                            @if($selected->spells_count === 0)
                                <form method="POST" action="{{ route('spell-collections.destroy', $selected) }}" class="sb-delete-form" onsubmit="return confirm('Excluir esta coleção vazia?')">
                                    @csrf @method('DELETE')
                                    <button class="sb-action sb-danger" type="submit">Excluir coleção</button>
                                </form>
                            @endif
                        </details>
                    @endif
                </div>
                <form class="sb-filters" method="GET" action="{{ route('spells.index') }}">
                    <input type="hidden" name="collection" value="{{ $selected->id }}">
                    <div class="sb-field"><label for="search">Buscar</label><input id="search" name="search" value="{{ request('search') }}" placeholder="Nome do feitiço"></div>
                    <div class="sb-field"><label for="filter_level">Círculo</label><select id="filter_level" name="level"><option value="">Todos</option>@for($i = 0; $i <= 9; $i++)<option value="{{ $i }}" @selected((string) request('level') === (string) $i)>{{ $i === 0 ? 'Truque' : $i.'º círculo' }}</option>@endfor</select></div>
                    <div class="sb-field"><label for="filter_school">Escola</label><select id="filter_school" name="school"><option value="">Todas</option>@foreach($schools as $school)<option @selected(request('school') === $school)>{{ $school }}</option>@endforeach</select></div>
                    <button class="sb-action sb-outline" type="submit">Filtrar</button>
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
                            <div class="sb-empty"><p>Nenhum feitiço encontrado.</p></div>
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
                <h2>Biblioteca</h2>
                <div class="sb-empty"><p>Crie uma coleção para organizar seus feitiços personalizados.</p></div>
            @endif
        </section>
    </div>
</x-app-layout>
