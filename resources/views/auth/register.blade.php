<x-guest-layout>
    <header class="sb-auth-header">
        <h1>Criar conta</h1>
        <p>Comece a organizar suas magias no Spellbound.</p>
    </header>
    <form method="POST" action="{{ route('register') }}" class="sb-form">
        @csrf
        <div class="sb-field">
            <label for="name">Nome</label>
            <input id="name" name="name" type="text" required autocomplete="name" value="{{ old('name') }}" autofocus
                @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif>
            @error('name')<p id="name-error" class="sb-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="sb-field">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" required autocomplete="username" value="{{ old('email') }}"
                @if ($errors->has('email')) aria-invalid="true" aria-describedby="email-error" @endif>
            @error('email')<p id="email-error" class="sb-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="sb-field">
            <label for="password">Senha</label>
            <input id="password" name="password" type="password" required autocomplete="new-password"
                @if ($errors->has('password')) aria-invalid="true" aria-describedby="password-error" @endif>
            @error('password')<p id="password-error" class="sb-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <div class="sb-field">
            <label for="password_confirmation">Confirmar senha</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password"
                @if ($errors->has('password_confirmation')) aria-invalid="true" aria-describedby="password_confirmation-error" @endif>
            @error('password_confirmation')<p id="password_confirmation-error" class="sb-error" role="alert">{{ $message }}</p>@enderror
        </div>
        <button type="submit" class="sb-button">Criar conta</button>
        <p class="sb-linkline">Já possui uma conta? <a href="{{ route('login') }}">Entrar</a></p>
    </form>
</x-guest-layout>
