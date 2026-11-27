<x-guest-layout>
    <header class="sb-auth-header">
        <h1>Recuperar senha</h1>
        <p>Informe o e-mail cadastrado para receber um link de redefinição.</p>
    </header>
    @if (session('status'))
        <p class="sb-status" role="status">{{ session('status') }}</p>
    @endif
    <form method="POST" action="{{ route('password.email') }}" class="sb-form">
        @csrf
        <div class="sb-field">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" required autocomplete="username" value="{{ old('email') }}" autofocus
                @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            @error('email')<p id="email-error" class="sb-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="sb-button">Enviar link de recuperação</button>
        <p class="sb-linkline"> <a href="{{ route('login') }}">Voltar ao login</a></p>
    </form>
</x-guest-layout>
