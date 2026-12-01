<dialog class="sb-grimoire-dialog sb-loadout-dialog" id="spell-loadouts" aria-label="Loadouts de feitiços">
    <div class="sb-cast-shell">
        <header class="sb-cast-header"><span class="sb-cast-seal">☷</span><div><small>Grimório</small><h2>Loadouts de feitiços</h2></div><button type="button" class="sb-dialog-close" data-dialog-close aria-label="Fechar">×</button></header>
        <p class="sb-dialog-feedback" role="status" hidden></p>
        <div class="sb-loadout-body">
            <form method="POST" action="{{ route('characters.loadouts.store', $character) }}" class="sb-loadout-form" data-store-url="{{ route('characters.loadouts.store', $character) }}">
                @csrf
                <input type="hidden" name="_method" value="POST">
                <label class="sb-resource-label">Nome<input name="name" maxlength="80" required></label>
                <label class="sb-resource-label">Descrição<input name="description" maxlength="255"></label>
                <div class="sb-loadout-tools"><strong>Escolher feitiços</strong><button type="button" class="sb-action sb-outline" data-loadout-current>Usar preparados atuais</button></div>
                <input type="search" data-loadout-search placeholder="Buscar feitiços..." aria-label="Buscar feitiços do loadout">
                <div class="sb-loadout-list">
                    @forelse($spells->filter(fn($spell) => $spell->level > 0 && !$spell->pivot->always_prepared) as $spell)
                        <label data-loadout-row data-name="{{ $spell->name }}"><input type="checkbox" name="spell_ids[]" value="{{ $spell->id }}" data-prepared="{{ (int) $spell->pivot->prepared }}"><span class="sb-cast-seal">@include('characters.partials.spell-image')</span><span><strong>{{ $spell->name }}</strong><small>{{ $spell->level }}º círculo · {{ $spell->school }}</small></span></label>
                    @empty
                        <p>Nenhum feitiço elegível.</p>
                    @endforelse
                </div>
                <div class="sb-rest-actions"><button type="button" class="sb-action sb-outline" data-loadout-reset>Novo</button><button type="submit" class="sb-action" data-loadout-save>Salvar loadout</button></div>
            </form>
            <aside class="sb-loadout-saved"><h3>Conjuntos salvos</h3>
                @forelse($loadouts as $loadout)
                    <div class="sb-loadout-card"><strong>{{ $loadout->name }}</strong><small>{{ count($loadout->spell_ids) }} feitiço(s)</small><p>{{ $loadout->description }}</p><div class="sb-rest-actions">
                        <button type="button" class="sb-action sb-outline" data-loadout-edit="{{ json_encode(['name' => $loadout->name, 'description' => $loadout->description, 'ids' => $loadout->spell_ids, 'url' => route('characters.loadouts.update', [$character, $loadout])]) }}">Editar</button>
                        <form method="POST" action="{{ route('characters.loadouts.apply', [$character, $loadout]) }}" onsubmit="return confirm('Substituir os feitiços preparados por este conjunto?')">@csrf <button class="sb-action" type="submit">Aplicar</button></form>
                        <form method="POST" action="{{ route('characters.loadouts.destroy', [$character, $loadout]) }}" onsubmit="return confirm('Excluir loadout?')">@csrf @method('DELETE') <button class="sb-action sb-outline" type="submit">Excluir</button></form>
                    </div></div>
                @empty
                    <p>Nenhum conjunto salvo.</p>
                @endforelse
            </aside>
        </div>
    </div>
</dialog>
