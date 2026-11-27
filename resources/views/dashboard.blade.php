<x-app-layout>
    <section class="sb-dashboard">
        <header class="sb-dashboard-heading">
            <div class="sb-dashboard-brand">
                <span class="sb-dashboard-seal" aria-hidden="true">S</span>
                <div>
                    <h1>Spellbound</h1>
                    <p>Grimório de magias</p>
                </div>
            </div>
            <a class="sb-account" href="{{ route('profile.edit') }}" aria-label="Meu perfil">
                <span class="sb-account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span>
                <span class="sb-account-identity">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->email }}</small>
                </span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
            </a>
        </header>
        @if(session('status'))<p class="sb-status" role="status">{{ session('status') }}</p>@endif
        <header class="sb-section-header sb-character-heading">
            <div><h1>Personagens</h1></div>
            <a class="sb-action" href="{{ route('characters.create') }}">+ Novo personagem</a>
        </header>
        <div class="sb-character-grid">
            @forelse($characters as $character)
                <article class="sb-character-card">
                    <a href="{{ route('characters.show', $character) }}" class="sb-character-cover">
                        @include('characters.partials.portrait')
                        <div><h2>{{ $character->name }}</h2><p>{{ $character->class_name }} · Nível {{ $character->level }}</p></div>
                    </a>
                    <div class="sb-character-foot"><span>{{ $character->spells_count }} feitiço(s)</span><a class="sb-action sb-outline" href="{{ route('characters.edit', $character) }}">Editar</a><a class="sb-action" href="{{ route('characters.show', $character) }}">Abrir grimório</a></div>
                </article>
            @empty
                <section class="sb-panel sb-empty sb-character-empty"><p>Nenhum personagem cadastrado.</p><a href="{{ route('characters.create') }}" class="sb-action">Criar personagem</a></section>
            @endforelse
        </div>
    </section>
</x-app-layout>
