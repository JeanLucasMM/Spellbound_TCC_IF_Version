<x-app-layout>
    <div class="sb-character-editor">
    <header class="sb-section-header">
        <div><h1>{{ $character->exists ? 'Editar personagem' : 'Novo personagem' }}</h1></div>
        <a class="sb-action sb-outline" href="{{ $character->exists ? route('characters.show', $character) : route('dashboard') }}">Voltar</a>
    </header>
    <section class="sb-panel sb-character-form">
        @if($errors->any())<div class="sb-notice" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <form class="sb-form" x-data="{
            className: @js(old('class_name', $character->class_name ?? '')),
            level: @js((int) old('level', $character->level)),
            casterType: @js(old('caster_type', $character->caster_type)),
            ability: @js(old('casting_ability', $character->casting_ability)),
            score: @js((int) old('casting_score', $character->casting_score)),
            dcBonus: @js((int) old('spell_save_dc_bonus', $character->spell_save_dc_bonus)),
            attackBonus: @js((int) old('spell_attack_bonus_extra', $character->spell_attack_bonus_extra)),
            presets: @js(\App\Models\Character::CLASS_PRESETS),
            applyPreset(name) {
                this.className = name;
                const preset = this.presets[name];
                if (preset) { this.casterType = preset[0]; this.ability = preset[1]; }
            },
            get proficiency() { return 2 + Math.floor((Math.min(20, Math.max(1, Number(this.level) || 1)) - 1) / 4); },
            get modifier() { return Math.floor((Math.min(30, Math.max(1, Number(this.score) || 10)) - 10) / 2); },
            get dc() { return 8 + this.proficiency + this.modifier + Number(this.dcBonus || 0); },
            get attack() { return this.proficiency + this.modifier + Number(this.attackBonus || 0); },
            signed(value) { return value >= 0 ? '+' + value : value; }
        }" method="POST" enctype="multipart/form-data" action="{{ $character->exists ? route('characters.update', $character) : route('characters.store') }}">
            @csrf
            @if($character->exists) @method('PATCH') @endif
            <div class="sb-character-editor-grid">
            <section class="sb-character-identity">
                <h2>Identidade</h2>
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
            <div class="sb-field"><label for="name">Nome do personagem</label><input id="name" name="name" value="{{ old('name', $character->name) }}" maxlength="100" required></div>
            <div class="sb-editor-grid">
                <div class="sb-field">
                    <label for="class_name">Classe</label>
                    <input id="class_name" name="class_name" x-model="className" @change="if (Object.prototype.hasOwnProperty.call(presets, className)) applyPreset(className)" value="{{ old('class_name', $character->class_name) }}" placeholder="Ex.: Mago, Artífice ou classe própria" maxlength="60" required autocomplete="off">
                    <details class="sb-class-suggestions">
                        <summary>Classes sugeridas</summary>
                        <div class="sb-class-options">
                            @foreach(\App\Models\Character::CLASS_PRESETS as $name => $preset)
                                <button type="button" class="sb-action sb-outline" @click="applyPreset(@js($name)); $el.closest('details').open = false">{{ $name }}</button>
                            @endforeach
                        </div>
                    </details>
                </div>
                <div class="sb-field"><label for="level">Nível</label><input type="number" id="level" name="level" min="1" max="20" x-model.number="level" value="{{ old('level', $character->level) }}" required></div>
            </div>
            @include('characters.partials.spell-list-select')
            </section>
            <section class="sb-casting-settings">
                <h2>Conjuração</h2>
                <div class="sb-editor-grid">
                    <div class="sb-field"><label for="caster_type">Progressão</label><select id="caster_type" name="caster_type" x-model="casterType" required>@foreach(\App\Models\Character::CASTING_TYPES as $key => $label)<option value="{{ $key }}" @selected(old('caster_type', $character->caster_type) === $key)>{{ $label }}</option>@endforeach</select></div>
                    <div class="sb-field"><label for="casting_ability">Atributo de conjuração</label><select id="casting_ability" name="casting_ability" x-model="ability" required>@foreach(\App\Models\Character::ABILITIES as $key => $label)<option value="{{ $key }}" @selected(old('casting_ability', $character->casting_ability) === $key)>{{ $label }}</option>@endforeach</select></div>
                    <div class="sb-field"><label for="casting_score">Valor do atributo</label><input type="number" id="casting_score" name="casting_score" min="1" max="30" x-model.number="score" value="{{ old('casting_score', $character->casting_score) }}" required></div>
                    <div class="sb-field"><label>Modificador</label><output class="sb-casting-output" x-text="signed(modifier)">{{ sprintf('%+d', $character->castingModifier()) }}</output></div>
                </div>
                <h3>Bônus mágicos</h3>
                <div class="sb-editor-grid">
                    <div class="sb-field"><label for="spell_save_dc_bonus">Bônus de CD</label><input type="number" id="spell_save_dc_bonus" name="spell_save_dc_bonus" min="-20" max="20" x-model.number="dcBonus" value="{{ old('spell_save_dc_bonus', $character->spell_save_dc_bonus) }}" required></div>
                    <div class="sb-field"><label for="spell_attack_bonus_extra">Bônus de ataque mágico</label><input type="number" id="spell_attack_bonus_extra" name="spell_attack_bonus_extra" min="-20" max="20" x-model.number="attackBonus" value="{{ old('spell_attack_bonus_extra', $character->spell_attack_bonus_extra) }}" required></div>
                </div>
                <div class="sb-casting-stats">
                    <div><span>Proficiência</span><strong x-text="signed(proficiency)">{{ sprintf('%+d', $character->proficiencyBonus()) }}</strong></div>
                    <div><span>CD</span><strong x-text="dc">{{ $character->spellSaveDc() }}</strong></div>
                    <div><span>Ataque mágico</span><strong x-text="signed(attack)">{{ sprintf('%+d', $character->spellAttackBonus()) }}</strong></div>
                </div>
            </section>
            </div>
            <div class="sb-character-editor-actions">
                <a class="sb-action sb-outline" href="{{ $character->exists ? route('characters.show', $character) : route('dashboard') }}">Cancelar</a>
                <button class="sb-action" type="submit">{{ $character->exists ? 'Salvar alterações' : 'Criar personagem' }}</button>
            </div>
        </form>
        @if($character->exists)
            <form class="sb-character-delete" method="POST" action="{{ route('characters.destroy', $character) }}" onsubmit="return confirm('Excluir este personagem e seu grimório? Os feitiços da biblioteca serão preservados.')">
                @csrf @method('DELETE')
                <button class="sb-action sb-danger" type="submit">Excluir personagem</button>
            </form>
        @endif
    </section>
    </div>
</x-app-layout>
