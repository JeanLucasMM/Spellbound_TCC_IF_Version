@if($character->concentrationSpell)
<dialog class="sb-grimoire-dialog sb-cast-dialog sb-concentration-dialog" id="concentration-check" aria-label="Salvamento de concentração">
    <form method="POST" action="{{ route('characters.concentration.check', $character) }}" class="sb-cast-shell" data-concentration-form data-close-after>
        @csrf
        <input type="hidden" name="spell_id" value="{{ $character->concentration_spell_id }}">
        <header class="sb-cast-header"><span class="sb-cast-seal">◎</span><div><small>Concentração</small><h2>Salvamento de Constituição</h2><p>{{ $character->concentrationSpell->name }}</p></div><button type="button" class="sb-dialog-close" data-dialog-close aria-label="Fechar">×</button></header>
        <p class="sb-dialog-feedback" role="status" hidden></p>
        <div class="sb-cast-body">
            <div class="sb-resource-grid">
                <label>Dano recebido<input type="number" name="damage" min="1" max="99999" required value="1"></label>
                <label>Mod. de salvaguarda<input type="number" data-concentration-mod min="-30" max="50" value="0" required></label>
                <div class="sb-concentration-dc"><small>CD</small><strong data-concentration-dc>10</strong></div>
            </div>
            <div class="sb-concentration-result"><svg viewBox="0 0 100 100" aria-hidden="true"><path d="M50 4 92 27 95 72 50 96 5 72 8 27Z M50 4 75 34 95 72 50 79 5 72 25 34Z M25 34 75 34 50 79Z" fill="none" stroke="currentColor" stroke-width="2"/><text x="50" y="54" text-anchor="middle" dominant-baseline="middle" fill="currentColor" data-concentration-die>20</text></svg><div><small>Resultado total</small><strong data-concentration-result>—</strong><p data-concentration-status>Role ou informe o total da mesa.</p></div></div>
            <button type="button" class="sb-action sb-outline" data-concentration-roll>Rolar d20 / novamente</button>
            <label class="sb-resource-label">Total da salvaguarda (com modificador)<input type="number" name="total" min="-100" max="200" required placeholder="Resultado"></label>
        </div>
        <footer class="sb-cast-footer"><button type="button" class="sb-action sb-outline" data-dialog-close>Cancelar</button><button type="submit" class="sb-action">Usar resultado</button></footer>
    </form>
</dialog>
@endif
