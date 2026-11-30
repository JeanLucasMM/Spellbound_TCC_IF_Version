@if($spell->pivot->image_path)
    <img src="{{ route('characters.spells.image', [$character, $spell]) }}?v={{ substr(sha1($spell->pivot->image_path), 0, 12) }}" alt="{{ $spell->name }}" loading="lazy">
@else
    <b>{{ $spell->level === 0 ? 'T' : $spell->level.'º' }}</b>
@endif
