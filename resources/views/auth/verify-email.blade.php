<x-guest-layout>
    <header class="sb-auth-header">
        <h1>Verificar e-mail</h1>
        <p>Confirme seu endereço de e-mail pelo link enviado. Caso não tenha recebido, solicite um novo envio.</p>
    </header>
    @if (session('status') === 'verification-link-sent')
        <p class="sb-status" role="status">Um novo link de verificação foi enviado.</p>
    @endif
    <form method="POST" action="{{ route('verification.send') }}" class="sb-form">
        @csrf
        <button type="submit" class="sb-button">Reenviar link de verificação</button>
    </form>
    <form method="POST" action="{{ route('logout') }}" class="sb-secondary-form">
        @csrf
        <button type="submit" class="sb-plain">Sair</button>
    </form>
</x-guest-layout>
