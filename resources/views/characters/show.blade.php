<x-app-layout>
    <div class="sb-grimoire-page">
        <header class="sb-grimoire-header">
            <div class="sb-grimoire-top">
                <div class="sb-grimoire-title">
                    <span class="sb-grimoire-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M12 6c-3-2.5-6-3-10-2v15c4-1 7-.5 10 2 3-2.5 6-3 10-2V4c-4-1-7-.5-10 2Zm0 0v15M5 8c1.5-.1 3 .3 4 1M5 12c1.5-.1 3 .3 4 1M15 9c1-.7 2.5-1.1 4-1M15 13c1-.7 2.5-1.1 4-1"/></svg></span>
                    <h1>Meu Grimório</h1>
                </div>
                <label class="sb-grimoire-search">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
                    <input type="search" id="grimoire-search" placeholder="Buscar no meu Grimório..." aria-label="Buscar no meu Grimório">
                </label>
                <div class="sb-grimoire-actions">
                    <button type="button" class="sb-action sb-outline" id="prepared-filter" aria-pressed="false"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16l-6 7v5l-4 2v-7L4 5Z"/></svg> Preparados</button>
                    <a class="sb-action sb-outline sb-hero-edit" href="{{ route('characters.edit', $character) }}" aria-label="Configurar personagem" title="Configurar personagem"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M5 19l2-2M17 7l2-2"/><circle cx="12" cy="12" r="7"/></svg></a>
                    <a class="sb-action sb-outline sb-hero-edit" href="{{ route('dashboard') }}" title="Voltar aos personagens" aria-label="Voltar aos personagens"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m10 5-7 7 7 7M3 12h18"/></svg></a>
                    <button class="sb-action" type="button" data-dialog-open="spell-catalog">+ Feitiço</button>
                </div>
            </div>
            <div class="sb-grimoire-identity">
                <div class="sb-grimoire-hero">
                    @include('characters.partials.portrait')
                    <div class="sb-hero-name">
                        <strong>{{ $character->name }}</strong>
                        <p>{{ $character->class_name }}</p>
                        <small>{{ $character->castingType() }}</small>
                    </div>
                    <span class="sb-hero-level">Nv. {{ $character->level }}</span>
                </div>
                <div class="sb-grimoire-magic">
                    <div><span>CD</span><strong>{{ $character->spellSaveDc() }}</strong><small>Dificuldade</small></div>
                    <div><span>Ataque</span><strong>{{ sprintf('%+d', $character->spellAttackBonus()) }}</strong><small>Ataque mágico</small></div>
                </div>
                <div class="sb-hero-counts">
                    <div><strong>{{ sprintf('%+d', $character->proficiencyBonus()) }}</strong><span>Proficiência</span></div>
                    <div><strong>{{ $spells->count() }}</strong><span>Feitiços</span></div>
                    <div><strong>{{ $spells->where('pivot.prepared', true)->count() }}</strong><span>Preparados</span></div>
                </div>
            </div>
            @include('characters.partials.slots')
        </header>
        @if(session('status'))<p class="sb-status" role="status">{{ session('status') }}</p>@endif
        @if($errors->any())<div class="sb-notice" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <div class="sb-grimoire-groups">
            @foreach($spells->groupBy('level') as $level => $group)
                <details class="sb-grimoire-circle" data-circle open>
                    <summary>
                        <span class="sb-grimoire-seal"><b>{{ $level == 0 ? 'T' : $level.'º' }}</b></span>
                        <span class="sb-circle-label"><strong>{{ $level == 0 ? 'Truques' : $level.'º círculo' }}</strong><small><span data-circle-count>{{ $group->count() }}</span> feitiço(s)</small></span>
                        <span class="sb-circle-line"></span>
                        <svg class="sb-chevron" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 7 5 5 5-5"/></svg>
                    </summary>
                    <div class="sb-circle-body">
                        <div class="sb-circle-spells">
                            @foreach($group as $spell)
                                @include('characters.partials.spell-row')
                            @endforeach
                        </div>
                    </div>
                </details>
            @endforeach
            <div class="sb-grimoire-empty" id="grimoire-empty" @if($spells->isNotEmpty()) hidden @endif>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.3" aria-hidden="true"><path d="M12 6c-3-2.5-6-3-10-2v15c4-1 7-.5 10 2 3-2.5 6-3 10-2V4c-4-1-7-.5-10 2Zm0 0v15M5 8h3m-3 4h3m8-4h3m-3 4h3"/></svg>
                <h2>{{ $spells->isEmpty() ? 'Nenhum feitiço aqui' : 'Nenhum feitiço encontrado' }}</h2>
                <p>{{ $spells->isEmpty() ? 'Adicione feitiços pelo catálogo.' : 'Altere os filtros para encontrar seus feitiços.' }}</p>
                <button class="sb-action sb-outline" type="button" data-dialog-open="spell-catalog">+ Adicionar feitiço</button>
            </div>
        </div>
        @include('characters.partials.catalog')
        @include('characters.partials.custom-slots')
        @if($reading && request()->integer('spell') === $reading->id && !request()->boolean('catalog'))
            <dialog class="sb-grimoire-dialog sb-spell-detail-dialog" id="spell-detail" data-auto-open aria-label="Detalhes do feitiço">
                <div class="sb-dialog-detail">
                    <span class="sb-detail-corner top-left"></span><span class="sb-detail-corner top-right"></span><span class="sb-detail-corner bottom-left"></span><span class="sb-detail-corner bottom-right"></span>
                    <button type="button" class="sb-dialog-close" data-dialog-close aria-label="Fechar">×</button>
                    @if(request()->boolean('cast'))
                        <h2 class="sb-cast-title">{{ $reading->name }}</h2>
                        @include('characters.partials.cast', ['spell' => $reading])
                    @endif
                    @include('spells.partials.reader', ['spell' => $reading])
                    @unless(request()->boolean('cast'))
                        @include('characters.partials.cast', ['spell' => $reading])
                    @endunless
                    <div class="sb-actions sb-reader-actions">
                        @if($reading->level > 0)
                            <form method="POST" action="{{ route('characters.spells.update', [$character, $reading]) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="prepared" value="{{ $reading->pivot->prepared ? 0 : 1 }}">
                                <button class="sb-action" type="submit">{{ $reading->pivot->prepared ? 'Despreparar' : 'Preparar' }}</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('characters.spells.destroy', [$character, $reading]) }}" onsubmit="return confirm('Remover do grimório? O feitiço continuará na biblioteca.')">
                            @csrf @method('DELETE')
                            <button class="sb-action sb-outline" type="submit">Remover</button>
                        </form>
                    </div>
                </div>
            </dialog>
        @endif
    </div>
    <script src="{{ asset('js/spellbound-grimoire.js') }}" defer></script>
</x-app-layout>
