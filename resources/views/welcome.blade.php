<x-guest-layout>
    <div class="sb-auth-header">
        <p class="sb-kicker">Dungeons &amp; Dragons</p>
        <h1>Seu grimório digital</h1>
        <p>Organize seus personagens e recursos mágicos em um só lugar.</p>
    </div>

    <div class="sb-form">
        @auth
            <a class="sb-button" href="{{ route('dashboard') }}" style="text-decoration: none">Acessar Spellbound</a>
        @else
            <a class="sb-button" href="{{ route('login') }}" style="text-decoration: none">Entrar</a>
            <p class="sb-linkline"><a href="{{ route('register') }}">Criar conta</a></p>
        @endauth
    </div>
</x-guest-layout>
