<x-app-layout>
    <header class="sb-section-header">
        <div><h1>{{ $spell->exists ? 'Editar feitiço' : 'Novo feitiço' }}</h1><p>Homebrew</p></div>
        <a class="sb-action sb-outline" href="{{ route('spells.index') }}">Voltar à biblioteca</a>
    </header>
    <section class="sb-panel sb-spell-editor">
        @if($errors->any())<div class="sb-notice" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <form method="POST" action="{{ $spell->exists ? route('spells.update', $spell) : route('spells.store') }}" class="sb-form">
            @csrf
            @if($spell->exists) @method('PATCH') @endif
            <div class="sb-editor-grid">
                <div class="sb-field"><label for="name">Nome do feitiço</label><input id="name" name="name" value="{{ old('name', $spell->name) }}" required maxlength="150"></div>
                <div class="sb-field"><label for="spell_collection_id">Coleção</label><select name="spell_collection_id" id="spell_collection_id" required>@foreach($collections as $collection)<option value="{{ $collection->id }}" @selected((int) old('spell_collection_id', $spell->spell_collection_id) === $collection->id)>{{ $collection->name }}</option>@endforeach</select></div>
                <div class="sb-field"><label for="level">Círculo</label><select name="level" id="level">@for($i = 0; $i <= 9; $i++)<option value="{{ $i }}" @selected((int) old('level', $spell->level) === $i)>{{ $i === 0 ? 'Truque' : $i.'º círculo' }}</option>@endfor</select></div>
                <div class="sb-field"><label for="school">Escola de magia</label><select id="school" name="school" required>@foreach($schools as $school)<option @selected(old('school', $spell->school) === $school)>{{ $school }}</option>@endforeach</select></div>
                @foreach(['casting_time' => 'Tempo de conjuração', 'range' => 'Alcance', 'duration' => 'Duração'] as $field => $label)
                    <div class="sb-field"><label for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $spell->$field) }}" required maxlength="100"></div>
                @endforeach
                <div class="sb-field"><label for="components">Componentes</label><input id="components" name="components" value="{{ old('components', $spell->components) }}" maxlength="30" placeholder="V, S, M"></div>
            </div>
            <div class="sb-actions">
                <label class="sb-check"><input type="hidden" name="concentration" value="0"><input type="checkbox" name="concentration" value="1" @checked(old('concentration', $spell->concentration))> Concentração</label>
                <label class="sb-check"><input type="hidden" name="ritual" value="0"><input type="checkbox" name="ritual" value="1" @checked(old('ritual', $spell->ritual))> Ritual</label>
            </div>
            <div class="sb-field"><label for="materials">Materiais (opcional)</label><textarea id="materials" name="materials" rows="2" maxlength="2000">{{ old('materials', $spell->materials) }}</textarea></div>
            <div class="sb-field"><label for="description">Descrição</label><textarea id="description" name="description" rows="7" required maxlength="20000">{{ old('description', $spell->description) }}</textarea></div>
            <div class="sb-field"><label for="higher_levels">Em círculos superiores (opcional)</label><textarea id="higher_levels" name="higher_levels" rows="3" maxlength="10000">{{ old('higher_levels', $spell->higher_levels) }}</textarea></div>
            <div class="sb-actions"><button type="submit" class="sb-action">{{ $spell->exists ? 'Salvar alterações' : 'Criar feitiço' }}</button><a href="{{ route('spells.index') }}" class="sb-action sb-outline">Cancelar</a></div>
        </form>
    </section>
</x-app-layout>
