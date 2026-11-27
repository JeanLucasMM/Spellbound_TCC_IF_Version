<x-guest-layout>
    <header class="sb-auth-header">
        <h1>Redefinir senha</h1>
        <p>Escolha uma nova senha para sua conta.</p>
    </header>
    <form method="POST" action="{{ route('password.store') }}" class="sb-form">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        <div class="sb-field">
            <label for="email">E-mail</label>
            <input id="email" name="email" type="email" required autocomplete="username" value="{{ old('email', $request->email) }}" autofocus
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
        <button type="submit" class="sb-button">Redefinir senha</button>
    </form>
</x-guest-layout>
