<x-app-layout>
    <header class="sb-section-header">
        <div><h1>{{ $character->exists ? 'Editar personagem' : 'Novo personagem' }}</h1></div>
        <a class="sb-action sb-outline" href="{{ route('dashboard') }}">Voltar</a>
    </header>
    <section class="sb-panel sb-character-form">
        @if($errors->any())<div class="sb-notice" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <form class="sb-form" method="POST" enctype="multipart/form-data" action="{{ $character->exists ? route('characters.update', $character) : route('characters.store') }}">
            @csrf
            @if($character->exists) @method('PATCH') @endif
            <div class="sb-portrait-field" x-data="{ preview: null }">
                <div class="sb-form-portrait">
                    <div x-show="!preview">@include('characters.partials.portrait')</div>
                    <span class="sb-hero-portrait" x-show="preview" x-cloak><img :src="preview" alt="Prévia do retrato"></span>
                </div>
                <div class="sb-field">
                    <label for="image">Retrato do personagem</label>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png,image/webp" @change="if (preview) URL.revokeObjectURL(preview); preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null">
                    <small class="sb-muted">JPG, PNG ou WebP · até 2 MB</small>
                    @if($character->image_path)
                        <label class="sb-remove-portrait"><input type="checkbox" name="remove_image" value="1" @checked(old('remove_image'))> Remover retrato atual</label>
                    @endif
                </div>
            </div>
            <div class="sb-field"><label for="name">Nome do personagem</label><input id="name" name="name" value="{{ old('name', $character->name) }}" maxlength="100" required autofocus></div>
            <div class="sb-editor-grid">
                <div class="sb-field"><label for="class_name">Classe de conjuração</label><select id="class_name" name="class_name" required>@foreach(\App\Models\Character::CLASSES as $class => $type)<option value="{{ $class }}" @selected(old('class_name', $character->class_name) === $class)>{{ $class }}</option>@endforeach</select></div>
                <div class="sb-field"><label for="level">Nível</label><input type="number" id="level" name="level" min="1" max="20" value="{{ old('level', $character->level) }}" required></div>
            </div>
            <button class="sb-action" type="submit">{{ $character->exists ? 'Salvar alterações' : 'Criar personagem' }}</button>
        </form>
        @if($character->exists)
            <form class="sb-character-delete" method="POST" action="{{ route('characters.destroy', $character) }}" onsubmit="return confirm('Excluir este personagem e seu grimório? Os feitiços da biblioteca serão preservados.')">
                @csrf @method('DELETE')
                <button class="sb-action sb-danger" type="submit">Excluir personagem</button>
            </form>
        @endif
    </section>
</x-app-layout>
