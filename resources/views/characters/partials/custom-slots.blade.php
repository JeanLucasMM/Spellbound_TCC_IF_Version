@if($character->caster_type === 'custom')
    <dialog class="sb-grimoire-dialog sb-casting-dialog" id="custom-slots" aria-label="Configurar espaços de magia">
        <div class="sb-dialog-detail">
            <button class="sb-dialog-close" type="button" data-dialog-close aria-label="Fechar">×</button>
            <h2>Espaços personalizados</h2>
            <form method="POST" action="{{ route('characters.slots.configure', $character) }}">
                @csrf @method('PATCH')
                <div class="sb-custom-slots-grid">
                    @for($level = 1; $level <= 9; $level++)
                        <label>{{ $level }}º círculo<input name="maximum[{{ $level }}]" type="number" min="0" max="20" required value="{{ old('maximum.'.$level, $slots->firstWhere('level', $level)?->maximum ?? 0) }}"></label>
                    @endfor
                </div>
                <button type="submit" class="sb-action">Salvar</button>
            </form>
        </div>
    </dialog>
@endif
