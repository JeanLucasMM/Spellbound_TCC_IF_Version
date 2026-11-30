<form class="sb-note-form" data-note="{{ $spell->id }}" method="POST" action="{{ route('characters.spells.notes', [$character, $spell]) }}">
    @csrf
    @method('PATCH')
    <textarea name="personal_notes" rows="2" maxlength="8000" placeholder="Uma observação para lembrar depois..." aria-label="Anotação pessoal">{{ $spell->pivot->personal_notes }}</textarea>
    <div><small data-note-status role="status">Salva automaticamente</small><button type="submit" class="sb-action sb-outline">Salvar</button></div>
</form>
