<dialog class="sb-grimoire-dialog sb-cast-dialog" id="casting-settings" aria-label="Configuração de conjuração">
    <form method="POST" action="{{ route('characters.casting.settings', $character) }}" class="sb-cast-shell" data-close-after>
        @csrf
        @method('PATCH')
        <header class="sb-cast-header"><span class="sb-cast-seal">⚙</span><div><small>Grimório</small><h2>Configuração de conjuração</h2><p>{{ $character->class_name }} · Nv. {{ $character->level }}</p></div><button type="button" class="sb-dialog-close" data-dialog-close aria-label="Fechar">×</button></header>
        <p class="sb-dialog-feedback" role="status" hidden></p>
        <div class="sb-cast-body">
            <div class="sb-resource-grid sb-settings-grid">
                <div class="sb-resource-label">@include('characters.partials.spell-list-select', ['listId' => 'settings_spell_list'])</div>
                <label>Progressão<select name="caster_type">@foreach(\App\Models\Character::CASTING_TYPES as $key => $label)<option value="{{ $key }}" @selected($character->caster_type === $key)>{{ $label }}</option>@endforeach</select></label>
                <label>Atributo<select name="casting_ability">@foreach(\App\Models\Character::ABILITIES as $key => $label)<option value="{{ $key }}" @selected($character->casting_ability === $key)>{{ $label }}</option>@endforeach</select></label>
                <label>Valor do atributo<input type="number" name="casting_score" min="1" max="30" value="{{ $character->casting_score }}" required></label>
                <label>Bônus de CD<input type="number" name="spell_save_dc_bonus" min="-20" max="20" value="{{ $character->spell_save_dc_bonus }}" required></label>
                <label>Bônus de ataque<input type="number" name="spell_attack_bonus_extra" min="-20" max="20" value="{{ $character->spell_attack_bonus_extra }}" required></label>
            </div>
        </div>
        <footer class="sb-cast-footer"><button type="button" class="sb-action sb-outline" data-dialog-close>Cancelar</button><button type="submit" class="sb-action">Salvar</button></footer>
    </form>
</dialog>
