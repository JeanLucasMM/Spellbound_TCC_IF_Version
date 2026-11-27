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
        <section class="sb-panel" aria-labelledby="characters-title">
            <h2 id="characters-title">Personagens</h2>
            <div class="sb-empty">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12 2.5 19.7 5.6v6c0 5.1-3.7 8.4-7.7 10.2-4-1.8-7.7-5.1-7.7-10.2v-6L12 2.5Z"/>
                    <circle cx="12" cy="9.3" r="2.4"/>
                    <path d="M7.5 16.8c.5-2.4 2.1-3.7 4.5-3.7s4 1.3 4.5 3.7"/>
                </svg>
                <p>Nenhum personagem cadastrado.</p>
            </div>
        </section>
    </section>
</x-app-layout>
