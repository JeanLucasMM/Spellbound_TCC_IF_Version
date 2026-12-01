<dialog id="collection-create" class="sb-grimoire-dialog sb-collection-dialog" aria-labelledby="collection-create-title" @if($errors->getBag('createCollection')->any()) data-library-reopen @endif>
    <header class="sb-dialog-header">
        <div><small>Homebrews</small><h2 id="collection-create-title">Nova coleção</h2></div>
        <button type="button" class="sb-dialog-close" data-library-close aria-label="Fechar">×</button>
    </header>
    <form method="POST" action="{{ route('spell-collections.store') }}" class="sb-form sb-collection-dialog-form">
        @csrf
        <div class="sb-field"><label for="collection_name">Nome da coleção</label><input id="collection_name" name="name" required maxlength="100" autofocus value="{{ $errors->getBag('createCollection')->any() ? old('name') : '' }}" placeholder="Ex.: Campanha do Jean">
            @foreach($errors->getBag('createCollection')->get('name') as $error)
                <p class="sb-error">{{ $error }}</p>
            @endforeach
        </div>
        <footer class="sb-actions"><button type="button" class="sb-action sb-outline" data-library-close>Cancelar</button><button type="submit" class="sb-action">Criar coleção</button></footer>
    </form>
</dialog>
@if($selected?->isOwnedBy(auth()->user()))
    <dialog id="collection-settings" class="sb-grimoire-dialog sb-collection-dialog" aria-labelledby="collection-settings-title" @if($errors->getBag('renameCollection')->any() || $errors->has('collection')) data-library-reopen @endif>
        <header class="sb-dialog-header">
            <div><small>Homebrews</small><h2 id="collection-settings-title">Configurar coleção</h2></div>
            <button type="button" class="sb-dialog-close" data-library-close aria-label="Fechar">×</button>
        </header>
        <form method="POST" action="{{ route('spell-collections.update', $selected) }}" class="sb-form sb-collection-dialog-form">
            @csrf
            @method('PATCH')
            <div class="sb-field"><label for="rename_collection">Nome da coleção</label><input id="rename_collection" name="name" value="{{ $errors->getBag('renameCollection')->any() ? old('name') : $selected->name }}" required maxlength="100" autofocus>
                @foreach($errors->getBag('renameCollection')->get('name') as $error)
                    <p class="sb-error">{{ $error }}</p>
                @endforeach
            </div>
            <footer class="sb-actions"><button type="button" class="sb-action sb-outline" data-library-close>Cancelar</button><button type="submit" class="sb-action">Salvar</button></footer>
        </form>
        <div class="sb-collection-delete">
            @if($selected->spells_count === 0)
                <form method="POST" action="{{ route('spell-collections.destroy', $selected) }}" onsubmit="return confirm('Excluir esta coleção vazia?')">
                    @csrf
                    @method('DELETE')
                    <button class="sb-action sb-danger" type="submit">Excluir coleção</button>
                </form>
            @else
                <p class="sb-small sb-muted">Mova ou exclua os feitiços antes de excluir a coleção.</p>
            @endif
            @if($errors->has('collection'))
                <p class="sb-error">{{ $errors->first('collection') }}</p>
            @endif
        </div>
    </dialog>
@endif
