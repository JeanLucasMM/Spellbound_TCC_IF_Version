<x-guest-layout>
    <header class="sb-auth-header">
        <p class="sb-kicker">Bem-vindo de volta</p>
        <h1>Entrar no Spellbound</h1>
        <p>Acesse sua conta para continuar sua aventura.</p>
    </header>
    @if (session('status'))
        <p class="sb-status" role="status">{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('login') }}" class="sb-form">
        @csrf
        <div class="sb-field">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" required autocomplete="username" value="{{ old('email') }}" autofocus
                @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            @error('email')<p id="email-error" class="sb-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="sb-field">
            <label for="password">Senha</label>
            <input id="password" name="password" type="password" required autocomplete="current-password"
                @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
            @error('password')<p id="password-error" class="sb-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="sb-options">
            <label class="sb-check" for="remember_me"><input id="remember_me" name="remember" type="checkbox" value="1" @checked(old('remember'))> Lembrar de mim</label>
            @if (Route::has('password.request'))
                <a href="{{ route('password.request') }}">Esqueceu a senha?</a>
            @endif
        </div>
        <button type="submit" class="sb-button">Entrar</button>
        @if (Route::has('register'))
        <p class="sb-linkline">Ainda não possui uma conta? <a href="{{ route('register') }}">Criar conta</a></p>
        @endif
    </form>
</x-guest-layout>
