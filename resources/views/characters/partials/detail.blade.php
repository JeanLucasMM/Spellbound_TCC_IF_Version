<dialog class="sb-grimoire-dialog sb-spell-detail-dialog sb-book-detail" id="spell-detail" data-spell="{{ $spell->id }}" @unless(request()->boolean('cast')) data-auto-open @endunless aria-label="{{ $spell->name }}">
    <div class="sb-book-shell">
        <span class="sb-detail-corner top-left"></span><span class="sb-detail-corner top-right"></span><span class="sb-detail-corner bottom-left"></span><span class="sb-detail-corner bottom-right"></span>
        <header class="sb-book-nav">
            <nav aria-label="Detalhes do feitiço">
                <button type="button" data-tab="spell" aria-selected="true">Feitiço</button>
                <button type="button" data-tab="origin" aria-selected="false">Origem &amp; usos</button>
                <button type="button" data-tab="image" aria-selected="false">▧ Imagem</button>
            </nav>
            <div class="sb-book-actions">
                <button type="button" class="sb-action" data-dialog-open="spell-cast">Conjurar</button>
                <button type="button" class="sb-dialog-close" data-dialog-close aria-label="Fechar">×</button>
            </div>
        </header>
        <p class="sb-dialog-feedback" role="status" hidden></p>
        <div class="sb-book-scroll">
            <article class="sb-book-article" data-tab-panel="spell">
                @include('spells.partials.reader')
            </article>
            <article class="sb-book-article" data-tab-panel="origin" hidden>
                <h2>Origem &amp; usos</h2>
                <div class="sb-cast-profile"><span><strong>{{ $character->class_name }}</strong><small>{{ $character->castingType() }}</small></span><span>CD <b>{{ $character->spellSaveDc() }}</b></span><span>Ataque <b>{{ sprintf('%+d', $character->spellAttackBonus()) }}</b></span></div>
                @if($spell->level > 0)
                    <form method="POST" action="{{ route('characters.spells.update', [$character, $spell]) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="prepared" value="{{ $spell->pivot->prepared ? 0 : 1 }}">
                        <button class="sb-action sb-outline" type="submit">{{ $spell->pivot->prepared ? 'Despreparar' : 'Preparar' }}</button>
                    </form>
                @endif
                <h3>Anotações pessoais</h3>
                @include('characters.partials.notes')
                <form class="sb-reader-actions" method="POST" action="{{ route('characters.spells.destroy', [$character, $spell]) }}" onsubmit="return confirm('Remover do grimório? O feitiço continuará na biblioteca.')" data-close-after>
                    @csrf
                    @method('DELETE')
                    <button class="sb-action sb-outline" type="submit">Remover do grimório</button>
                </form>
            </article>
            <article class="sb-book-article" data-tab-panel="image" hidden>
                <h2>Imagem do feitiço</h2>
                <div class="sb-spell-art">
                    @include('characters.partials.spell-image')
                </div>
                <form method="POST" action="{{ route('characters.spells.image.store', [$character, $spell]) }}" enctype="multipart/form-data" class="sb-art-form">
                    @csrf
                    <label>JPG, PNG, WebP ou GIF · até 10 MB<input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" required></label>
                    <button type="submit" class="sb-action">Salvar imagem</button>
                </form>
                @if($spell->pivot->image_path)
                    <form method="POST" action="{{ route('characters.spells.image.destroy', [$character, $spell]) }}" class="sb-art-form">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sb-action sb-outline">Remover imagem</button>
                    </form>
                @endif
            </article>
        </div>
    </div>
</dialog>
@include('characters.partials.cast')
