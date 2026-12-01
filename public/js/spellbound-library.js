const library = document.querySelector('.sb-library-page');
if (library) {
    library.querySelectorAll('[data-library-open]').forEach(button => {
        button.addEventListener('click', () => document.getElementById(button.dataset.libraryOpen)?.showModal());
    });
    library.querySelectorAll('.sb-collection-dialog').forEach(dialog => {
        dialog.querySelectorAll('[data-library-close]').forEach(button => button.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('click', event => {
            if (event.target === dialog) {
                const box = dialog.getBoundingClientRect();
                if (event.clientX < box.left || event.clientX > box.right || event.clientY < box.top || event.clientY > box.bottom) dialog.close();
            }
        });
    });
    library.querySelector('[data-library-reopen]')?.showModal();

    const filters = library.querySelector('.sb-filters');
    if (filters) {
        const panel = filters.closest('.sb-catalog-panel');
        let timer;
        let pending;
        let revision = 0;

        function refresh(url, delay = 0, preserveList = false) {
            clearTimeout(timer);
            pending?.abort();
            const current = ++revision;
            panel.setAttribute('aria-busy', 'true');
            timer = setTimeout(async () => {
                pending = new AbortController();
                try {
                    const response = await fetch(url, {signal: pending.signal, credentials: 'same-origin'});
                    if (!response.ok) throw new Error('Não foi possível atualizar a biblioteca.');
                    const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                    if (current !== revision) return;
                    const next = page.querySelector('.sb-catalog-panel .sb-catalog');
                    if (!next) throw new Error('Não foi possível atualizar a biblioteca. Confira sua sessão.');
                    const old = panel.querySelector('.sb-catalog');
                    const scroll = old.querySelector('.sb-catalog-list')?.scrollTop ?? 0;
                    if (preserveList) {
                        const opened = [...old.querySelectorAll('.sb-circle-group')].map(group => group.open);
                        next.querySelectorAll('.sb-circle-group').forEach((group, index) => {
                            if (index < opened.length) group.open = opened[index];
                            if (group.querySelector('.is-selected')) group.open = true;
                        });
                    }
                    old.replaceWith(next);
                    panel.querySelector('.sb-pagination')?.remove();
                    const pagination = page.querySelector('.sb-catalog-panel .sb-pagination');
                    if (pagination) panel.append(pagination);
                    if (preserveList) {
                        const list = next.querySelector('.sb-catalog-list');
                        if (list) list.scrollTop = scroll;
                        if (window.matchMedia('(max-width: 1019px), (max-height: 539px)').matches) next.querySelector('.sb-reader')?.scrollIntoView({block: 'start'});
                    }
                    const address = new URL(url);
                    address.hash = '';
                    history.replaceState(null, '', address);
                    panel.querySelector('[data-library-error]')?.remove();
                } catch (error) {
                    if (error.name === 'AbortError' || current !== revision) return;
                    let notice = panel.querySelector('[data-library-error]');
                    if (!notice) {
                        notice = document.createElement('p');
                        notice.dataset.libraryError = '1';
                        notice.setAttribute('role', 'status');
                        filters.after(notice);
                    }
                    notice.textContent = error.message;
                } finally {
                    if (current === revision) panel.removeAttribute('aria-busy');
                }
            }, delay);
        }

        function filterLibrary(delay = 0) {
            const url = new URL(filters.action);
            url.search = new URLSearchParams(new FormData(filters)).toString();
            refresh(url, delay);
        }

        filters.addEventListener('input', event => { if (event.target.name === 'search') filterLibrary(350); });
        filters.addEventListener('change', event => { if (event.target.matches('select')) filterLibrary(); });
        filters.addEventListener('submit', event => { event.preventDefault(); filterLibrary(); });
        panel.addEventListener('click', event => {
            const link = event.target.closest('.sb-catalog-row, .sb-pagination a');
            if (!link || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
            event.preventDefault();
            if (panel.getAttribute('aria-busy') === 'true') return;
            const url = new URL(link.href);
            for (const [key, value] of new FormData(filters)) {
                if ((url.searchParams.get(key) ?? (key === 'spell_list' ? 'all' : '')) !== value) {
                    filterLibrary();
                    return;
                }
            }
            refresh(url, 0, link.matches('.sb-catalog-row'));
        });
    }
}

const spellEditor = document.querySelector('[data-spell-editor]');
if (spellEditor) {
    const material = spellEditor.querySelector('[value="M"][name="component_codes[]"]');
    const field = spellEditor.querySelector('[data-spell-materials]');
    const level = spellEditor.querySelector('#level');
    const scaling = spellEditor.querySelector('[data-spell-scaling-label]');
    function updateMaterials() {
        field.hidden = !material.checked;
        field.querySelector('textarea').disabled = !material.checked;
    }
    function updateScaling() {
        scaling.textContent = (level.value === '0' ? 'Aprimoramento do truque' : 'Em círculos superiores') + ' (opcional)';
    }
    material.addEventListener('change', updateMaterials);
    level.addEventListener('change', updateScaling);
    updateMaterials();
    updateScaling();
}
