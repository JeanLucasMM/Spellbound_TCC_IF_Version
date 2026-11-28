const search = document.getElementById('grimoire-search');
const prepared = document.getElementById('prepared-filter');
const empty = document.getElementById('grimoire-empty');

function filterGrimoire() {
    const term = search.value.trim().toLocaleLowerCase('pt-BR');
    const onlyPrepared = prepared.getAttribute('aria-pressed') === 'true';
    let total = 0;

    document.querySelectorAll('[data-circle]').forEach(circle => {
        let count = 0;
        circle.querySelectorAll('[data-grimoire-row]').forEach(row => {
            const matches = row.dataset.search.toLocaleLowerCase('pt-BR').includes(term)
                && (!onlyPrepared || row.dataset.prepared === '1');
            row.hidden = !matches;
            if (matches) count++;
        });
        circle.hidden = count === 0;
        if (count && (term || onlyPrepared)) circle.open = true;
        circle.querySelector('[data-circle-count]').textContent = count;
        total += count;
    });
    empty.hidden = total > 0;
}

search.addEventListener('input', filterGrimoire);
prepared.addEventListener('click', () => {
    prepared.setAttribute('aria-pressed', prepared.getAttribute('aria-pressed') !== 'true');
    filterGrimoire();
});

document.querySelectorAll('[data-dialog-open]').forEach(button => {
    button.addEventListener('click', () => document.getElementById(button.dataset.dialogOpen).showModal());
});

document.querySelectorAll('.sb-grimoire-dialog').forEach(dialog => {
    dialog.querySelectorAll('[data-dialog-close]').forEach(button => {
        button.addEventListener('click', () => dialog.close());
    });
    dialog.addEventListener('click', event => {
        if (event.target === dialog) {
            const bounds = dialog.getBoundingClientRect();
            if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
        }
    });
    dialog.addEventListener('close', () => {
        const url = new URL(location.href);
        ['catalog', 'catalog_spell', 'spell', 'cast', 'collection', 'search', 'page'].forEach(key => url.searchParams.delete(key));
        history.replaceState(null, '', url);
    });
});

document.querySelector('[data-auto-open]')?.showModal();
