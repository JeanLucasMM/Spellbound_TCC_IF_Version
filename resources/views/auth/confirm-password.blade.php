<x-guest-layout>
    <header class="sb-auth-header">
        <h1>Confirmar senha</h1>
        <p>Por segurança, confirme sua senha para continuar.</p>
    </header>
    <form method="POST" action="{{ route('password.confirm') }}" class="sb-form">
        @csrf
        <div class="sb-field">
            <label for="password">Senha</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" autofocus
                @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
            @error('password')<p id="password-error" class="sb-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="sb-button">Confirmar</button>
    </form>
</x-guest-layout>
