<x-app-layout>
    <header class="sb-section-header">
        <div><h1>Meu perfil</h1><p>Gerencie os dados e a segurança da sua conta.</p></div>
    </header>
    <div class="sb-profile-grid">
        <section class="sb-panel sb-settings">
            <h2>Dados da conta</h2>
            @if(session('status') === 'profile-updated')
                <p class="sb-status" role="status">Dados atualizados.</p>
            @endif
            <form class="sb-form" method="POST" action="{{ route('profile.update') }}">
                @csrf
                @method('PATCH')
                <div class="sb-field">
                    <label for="name">Nome</label>
                    <input id="name" name="name" value="{{ old('name', $user->name) }}" required autocomplete="name" maxlength="255">
                    @error('name') <p class="sb-error">{{ $message }}</p> @enderror
                </div>
                <div class="sb-field">
                    <label for="email">E-mail</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $user->email) }}" required autocomplete="email">
                    @error('email') <p class="sb-error">{{ $message }}</p> @enderror
                </div>
                <button class="sb-action" type="submit">Salvar alterações</button>
            </form>
            @if($user instanceof \Illuminate\Contracts\Auth\MustVerifyEmail && ! $user->hasVerifiedEmail())
                <form class="sb-verify" method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <p>Seu e-mail ainda não foi verificado.</p>
                    <button type="submit" class="sb-plain">Reenviar link de verificação</button>
                </form>
                @if(session('status') === 'verification-link-sent')
                    <p class="sb-status">Link de verificação enviado.</p>
                @endif
            @endif
        </section>
        <section class="sb-panel sb-settings">
            <h2>Alterar senha</h2>
            @if(session('status') === 'password-updated')
                <p class="sb-status" role="status">Senha atualizada.</p>
            @endif
            <form class="sb-form" method="POST" action="{{ route('password.update') }}">
                @csrf
                @method('PUT')
                @foreach(['current_password' => 'Senha atual', 'password' => 'Nova senha', 'password_confirmation' => 'Confirmar nova senha'] as $field => $label)
                    <div class="sb-field">
                        <label for="update_{{ $field }}">{{ $label }}</label>
                        <input type="password" id="update_{{ $field }}" name="{{ $field }}" required autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}">
                        @error($field, 'updatePassword') <p class="sb-error">{{ $message }}</p> @enderror
                    </div>
                @endforeach
                <button class="sb-action" type="submit">Atualizar senha</button>
            </form>
        </section>
        <section class="sb-panel sb-settings sb-danger-panel">
            <h2>Excluir conta</h2>
            <p class="sb-muted">A exclusão é permanente e remove os dados vinculados à sua conta.</p>
            <details @if($errors->userDeletion->any()) open @endif>
                <summary class="sb-action sb-danger">Excluir minha conta</summary>
                <form class="sb-form sb-delete-form" method="POST" action="{{ route('profile.destroy') }}">
                    @csrf
                    @method('DELETE')
                    <div class="sb-field">
                        <label for="delete_password">Confirme sua senha</label>
                        <input id="delete_password" type="password" name="password" required autocomplete="current-password">
                        @error('password', 'userDeletion') <p class="sb-error">{{ $message }}</p> @enderror
                    </div>
                    <button class="sb-action sb-danger" type="submit">Confirmar exclusão definitiva</button>
                </form>
            </details>
        </section>
    </div>
</x-app-layout>
