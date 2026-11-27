<span class="sb-hero-portrait" aria-hidden="true">
    @if($character->image_path)
        <img src="{{ route('characters.image', $character) }}" alt="" loading="lazy">
    @else
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
            <path d="M12 2.5 20 6v5.6c0 5-3.8 8.1-8 10-4.2-1.9-8-5-8-10V6l8-3.5Z"/>
            <circle cx="12" cy="9" r="2.5"/><path d="M7.5 16c.5-2.1 2.2-3.5 4.5-3.5s4 1.4 4.5 3.5"/>
        </svg>
    @endif
</span>
