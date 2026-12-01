<x-app-layout>
    <link rel="stylesheet" href="{{ asset('css/spellbound-library.css') }}?v=1016">
    @php
        $collection = $collections->firstWhere('id', $spell->spell_collection_id);
        $componentCodes = old('components_set') ? (array) old('component_codes', []) : array_map('trim', explode(',', $spell->components ?? ''));
        $classLists = old('class_lists_set') ? (array) old('class_lists', []) : ($spell->class_lists ?? []);
    @endphp
    <div class="sb-spell-form-page">
        <header class="sb-section-header sb-library-header">
            <div><p class="sb-editor-collection">Homebrews · {{ $collection->name }}</p><h1>{{ $spell->exists ? 'Editar feitiço' : 'Novo feitiço' }}</h1></div>
            <a class="sb-action sb-outline" href="{{ route('spells.index', ['collection' => $collection->id]) }}">Voltar à coleção</a>
        </header>
        <section class="sb-panel sb-spell-editor sb-homebrew-editor">
            @if($errors->any())
                <div class="sb-notice" role="alert">
                    @foreach($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif
            <form method="POST" action="{{ $spell->exists ? route('spells.update', $spell) : route('spells.store') }}" class="sb-form" data-spell-editor>
                @csrf
                @if($spell->exists)
                    @method('PATCH')
                @else
                    <input type="hidden" name="spell_collection_id" value="{{ $collection->id }}">
                @endif
                <div class="sb-homebrew-grid">
                    <section class="sb-editor-section">
                        <h2>Identidade e regras</h2>
                        <div class="sb-field"><label for="name">Nome do feitiço</label><input id="name" name="name" value="{{ old('name', $spell->name) }}" required maxlength="150" placeholder="Nome"></div>
                        @if($spell->exists)
                            <div class="sb-field"><label for="spell_collection_id">Coleção</label><select name="spell_collection_id" id="spell_collection_id" required>
                                @foreach($collections as $option)
                                    <option value="{{ $option->id }}" @selected((int) old('spell_collection_id', $spell->spell_collection_id) === $option->id)>{{ $option->name }}</option>
                                @endforeach
                            </select></div>
                        @endif
                        <div class="sb-editor-grid">
                            <div class="sb-field"><label for="level">Círculo</label><select name="level" id="level">
                                @for($i = 0; $i <= 9; $i++)
                                    <option value="{{ $i }}" @selected((int) old('level', $spell->level) === $i)>{{ $i === 0 ? 'Truque' : $i.'º círculo' }}</option>
                                @endfor
                            </select></div>
                            <div class="sb-field"><label for="school">Escola de magia</label><select id="school" name="school" required>
                                @foreach($schools as $school)
                                    <option @selected(old('school', $spell->school) === $school)>{{ $school }}</option>
                                @endforeach
                            </select></div>
                            @foreach(['casting_time' => ['Tempo de conjuração', '1 ação'], 'range' => ['Alcance', '60 ft.'], 'duration' => ['Duração', 'Instantânea']] as $field => [$label, $hint])
                                <div class="sb-field"><label for="{{ $field }}">{{ $label }}</label><input id="{{ $field }}" name="{{ $field }}" value="{{ old($field, $spell->$field) }}" required maxlength="100" placeholder="{{ $hint }}"></div>
                            @endforeach
                            <fieldset class="sb-editor-fieldset">
                                <legend>Propriedades</legend>
                                <div class="sb-editor-toggles">
                                    <label class="sb-list-choice"><input type="hidden" name="concentration" value="0"><input type="checkbox" name="concentration" value="1" @checked(old('concentration', $spell->concentration))> Concentração</label>
                                    <label class="sb-list-choice"><input type="hidden" name="ritual" value="0"><input type="checkbox" name="ritual" value="1" @checked(old('ritual', $spell->ritual))> Ritual</label>
                                </div>
                            </fieldset>
                        </div>
                        <fieldset class="sb-editor-fieldset">
                            <legend>Componentes</legend>
                            <input type="hidden" name="components_set" value="1">
                            <div class="sb-editor-components">
                                @foreach(['V' => 'Verbal', 'S' => 'Somático', 'M' => 'Material'] as $code => $label)
                                    <label class="sb-list-choice"><input type="checkbox" name="component_codes[]" value="{{ $code }}" @checked(in_array($code, $componentCodes, true))><strong>{{ $code }}</strong> {{ $label }}</label>
                                @endforeach
                            </div>
                            <div class="sb-field sb-materials-field" data-spell-materials><label for="materials">Materiais necessários</label><textarea id="materials" name="materials" rows="2" maxlength="2000" placeholder="Ex.: uma pérola de 100 po">{{ old('materials', $spell->materials) }}</textarea></div>
                        </fieldset>
                        <fieldset class="sb-list-picker sb-editor-lists">
                            <legend>Listas de feitiços</legend>
                            <input type="hidden" name="class_lists_set" value="1">
                            <div class="sb-list-options">
                                @foreach(\App\Models\Spell::LISTS as $code => $label)
                                    <label class="sb-list-choice"><input type="checkbox" name="class_lists[]" value="{{ $code }}" @checked(in_array($code, $classLists, true))><span>{{ $label }}</span></label>
                                @endforeach
                            </div>
                            <small class="sb-list-hint">Sem seleção, fica disponível para todas as classes.</small>
                        </fieldset>
                    </section>
                    <section class="sb-editor-section sb-editor-writing">
                        <h2>Descrição do feitiço</h2>
                        <div class="sb-field"><label for="description">Efeito</label><textarea id="description" name="description" rows="10" required maxlength="20000" placeholder="Descreva o efeito do feitiço...">{{ old('description', $spell->description) }}</textarea></div>
                        <div class="sb-field"><label for="higher_levels" data-spell-scaling-label>{{ (int) old('level', $spell->level) === 0 ? 'Aprimoramento do truque' : 'Em círculos superiores' }} (opcional)</label><textarea id="higher_levels" name="higher_levels" rows="5" maxlength="10000" placeholder="Descreva como o efeito é aprimorado...">{{ old('higher_levels', $spell->higher_levels) }}</textarea></div>
                        <small class="sb-list-hint">Os dados (como 2d6) e termos de regras reconhecidos são destacados automaticamente na leitura.</small>
                    </section>
                </div>
                <footer class="sb-actions sb-editor-footer">
                    <a href="{{ route('spells.index', ['collection' => $collection->id]) }}" class="sb-action sb-outline">Cancelar</a>
                    <button type="submit" class="sb-action">{{ $spell->exists ? 'Salvar alterações' : 'Criar feitiço' }}</button>
                </footer>
            </form>
        </section>
    </div>
    <script src="{{ asset('js/spellbound-library.js') }}?v=1016" defer></script>
</x-app-layout>
