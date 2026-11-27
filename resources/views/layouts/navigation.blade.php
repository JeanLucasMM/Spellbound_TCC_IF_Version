<aside class="sb-sidebar" aria-label="Navegação principal">
    <div class="sb-sidebar-top">
        <a class="sb-sidebar-logo" href="{{ route('dashboard') }}" aria-label="Spellbound — início" title="Início">S</a>
    </div>
    <nav class="sb-sidebar-menu" aria-label="Seções">
        <a href="{{ route('dashboard') }}" @class(['sb-sidebar-link', 'is-active' => request()->routeIs('dashboard', 'characters.*')]) @if(request()->routeIs('dashboard', 'characters.*')) aria-current="page" @endif aria-label="Personagens">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M12 2.5 19.7 5.6v6c0 5.1-3.7 8.4-7.7 10.2-4-1.8-7.7-5.1-7.7-10.2v-6L12 2.5Z"/>
                <circle cx="12" cy="9.3" r="2.4"/>
                <path d="M7.5 16.8c.5-2.4 2.1-3.7 4.5-3.7s4 1.3 4.5 3.7"/>
            </svg>
            <span class="sb-sidebar-tooltip">Personagens</span>
        </a>
        <a href="{{ route('spells.index') }}" @class(['sb-sidebar-link', 'is-active' => request()->routeIs('spells.*')]) @if(request()->routeIs('spells.*')) aria-current="page" @endif aria-label="Feitiços">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 5c-3-2-7-2-10-1v15c3-1 7-1 10 1 3-2 7-2 10-1V4c-3-1-7-1-10 1Zm0 0v15M5 8h4m-4 4h4m6-4h4m-4 4h4"/></svg>
            <span class="sb-sidebar-tooltip">Feitiços</span>
        </a>
    </nav>
    <div class="sb-sidebar-footer">
        <a href="{{ route('profile.edit') }}" @class(['sb-sidebar-link', 'is-active' => request()->routeIs('profile.*')]) @if(request()->routeIs('profile.*')) aria-current="page" @endif aria-label="Meu perfil">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/></svg>
            <span class="sb-sidebar-tooltip">Meu perfil</span>
        </a>
        <x-spellbound-theme />
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="sb-sidebar-link" type="submit" aria-label="Sair da conta">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 17l5-5-5-5M20 12H9M13 4H6a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h7"/></svg>
                <span class="sb-sidebar-tooltip">Sair</span>
            </button>
        </form>
    </div>
</aside>
