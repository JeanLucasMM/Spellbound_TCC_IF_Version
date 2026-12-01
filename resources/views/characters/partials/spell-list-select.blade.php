@php
    $mode = old('spell_list_mode', $character->spell_lists === null ? 'auto' : (in_array('all', $character->spell_lists, true) ? 'all' : 'selected'));
    $selectedLists = old('spell_lists', old('spell_list_mode') !== null ? [] : ($character->spell_lists ?? $character->effectiveSpellLists()));
@endphp
<fieldset class="sb-list-picker" x-data="{ mode: @js($mode) }">
    <legend>Listas de feitiços</legend>
    <div class="sb-list-modes">
        @foreach(['auto' => 'Automática', 'selected' => 'Personalizar', 'all' => 'Todas'] as $key => $label)
            <label class="sb-list-choice">
                <input type="radio" name="spell_list_mode" value="{{ $key }}" x-model="mode" @checked($mode === $key)>
                <span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
    <p class="sb-list-hint" x-show="mode === 'auto'">Segue a classe informada.</p>
    <p class="sb-list-hint" x-show="mode === 'all'" x-cloak>Sem restrição por classe.</p>
    <div x-show="mode === 'selected'" x-cloak>
        <div class="sb-list-options">
            @foreach(\App\Models\Spell::LISTS as $code => $label)
                <label class="sb-list-choice">
                    <input type="checkbox" name="spell_lists[]" value="{{ $code }}" :disabled="mode !== 'selected'" @checked(in_array($code, (array) $selectedLists, true))>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
        <p class="sb-list-hint">Sem seleção: apenas homebrews sem restrição.</p>
    </div>
</fieldset>
