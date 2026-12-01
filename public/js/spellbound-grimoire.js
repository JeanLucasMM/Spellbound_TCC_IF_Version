const grimoire = document.querySelector('[data-grimoire-url]');
const base = grimoire.dataset.grimoireUrl;
let catalogUrl = new URL(base);
catalogUrl.searchParams.set('catalog', '1');
let busy = false;
let noticeTimer;
let filterTimer;
let filterRevision = 0;
const noteTimers = new Map();
const noteRequests = new Map();

function filterGrimoire(openMatches = true) {
    const term = grimoire.querySelector('#grimoire-search').value.trim().toLocaleLowerCase('pt-BR');
    const onlyPrepared = grimoire.querySelector('#prepared-filter').getAttribute('aria-pressed') === 'true';
    let total = 0;
    grimoire.querySelectorAll('[data-circle]').forEach(circle => {
        let count = 0;
        circle.querySelectorAll('[data-grimoire-row]').forEach(row => {
            const matches = row.dataset.search.toLocaleLowerCase('pt-BR').includes(term) && (!onlyPrepared || row.dataset.prepared === '1');
            row.hidden = !matches;
            if (matches) count++;
        });
        circle.hidden = count === 0;
        if (openMatches && count && (term || onlyPrepared)) circle.open = true;
        circle.querySelector('[data-circle-count]').textContent = count;
        total += count;
    });
    grimoire.querySelector('#grimoire-empty').hidden = total > 0;
}

function showMessage(message, error = false) {
    const dialogs = [...grimoire.querySelectorAll('dialog[open]')];
    const dialog = dialogs.find(node => node.matches(':modal') && node === document.activeElement?.closest('dialog')) || dialogs.at(-1);
    let target = dialog?.querySelector('.sb-dialog-feedback') || grimoire.querySelector('.sb-live-notice');
    target.textContent = message;
    target.hidden = false;
    target.classList.toggle('is-error', error);
    if (target.matches('.sb-live-notice')) {
        clearTimeout(noticeTimer);
        if (!error) noticeTimer = setTimeout(() => { target.hidden = true; }, 3200);
    }
}

async function request(url, options = {}) {
    const response = await fetch(url, { ...options, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', ...options.headers } });
    if (!response.ok) {
        const data = await response.json().catch(() => ({}));
        throw new Error(Object.values(data.errors || {}).flat()[0] || data.message || 'Não foi possível concluir a operação.');
    }
    return response;
}

async function fragment(url) {
    const response = await request(url, {headers: {Accept: 'text/html', 'X-Grimoire-Fragment': '1'}});
    const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
    const content = doc.querySelector('[data-grimoire-url]');
    if (!content) throw new Error('Não foi possível atualizar o grimório. Confira sua sessão.');
    return content;
}

function selectTab(dialog, tab) {
    dialog.querySelectorAll('[data-tab]').forEach(button => button.setAttribute('aria-selected', String(button.dataset.tab === tab)));
    dialog.querySelectorAll('[data-tab-panel]').forEach(panel => panel.hidden = panel.dataset.tabPanel !== tab);
    dialog.querySelector('.sb-book-scroll').scrollTop = 0;
}

function toggleNote(row, open) {
    const editor = row.querySelector('[data-note-editor]');
    editor.hidden = !open;
    row.querySelector('[data-note-toggle]').setAttribute('aria-expanded', String(open));
    const preview = row.querySelector('[data-note-preview]');
    preview.hidden = open || !preview.textContent.trim();
}

async function saveNote(form) {
    const id = form.dataset.note;
    clearTimeout(noteTimers.get(id));
    noteTimers.delete(id);
    const value = form.elements.personal_notes.value;
    const status = form.querySelector('[data-note-status]');
    status.textContent = 'Salvando…';
    const previous = noteRequests.get(id) || Promise.resolve();
    const task = previous.catch(() => {}).then(async () => {
        const data = new FormData(form);
        data.set('personal_notes', value);
        await request(form.action, {method: 'POST', body: data});
        grimoire.querySelectorAll(`[data-note="${id}"]`).forEach(other => {
            if (other !== form && other.dataset.dirty !== '1') other.elements.personal_notes.value = value;
            if (other.elements.personal_notes.value === value) {
                delete other.dataset.dirty;
                other.querySelector('[data-note-status]').textContent = 'Salvo';
            }
        });
        const row = grimoire.querySelector(`[data-spell-id="${id}"]`);
        if (row) {
            row.querySelector('[data-note-preview]').textContent = value;
            row.querySelector('[data-note-preview]').hidden = !value.trim() || !row.querySelector('[data-note-editor]').hidden;
        }
    });
    noteRequests.set(id, task);
    try { await task; } catch (error) { status.textContent = 'Erro ao salvar'; throw error; }
    finally { if (noteRequests.get(id) === task) noteRequests.delete(id); }
}

async function flushNotes() {
    await Promise.all([...noteRequests.values()]);
    for (const form of grimoire.querySelectorAll('[data-note][data-dirty="1"]')) await saveNote(form);
}

function replaceRegion(selector, fresh) {
    const current = grimoire.querySelector(selector);
    const next = fresh.querySelector(selector);
    if (current && next) current.replaceWith(next);
}

function refreshMain(fresh) {
    const circles = new Map([...grimoire.querySelectorAll('[data-circle]')].map(node => [node.dataset.circle, node.open]));
    const notes = [...grimoire.querySelectorAll('[data-note-editor]:not([hidden])')].map(node => node.closest('[data-spell-id]').dataset.spellId);
    ['.sb-slot-section', '.sb-grimoire-identity', '.sb-grimoire-groups'].forEach(selector => replaceRegion(selector, fresh));
    grimoire.querySelectorAll('[data-circle]').forEach(node => { if (circles.has(node.dataset.circle)) node.open = circles.get(node.dataset.circle); });
    notes.forEach(id => { const row = grimoire.querySelector(`[data-spell-id="${id}"]`); if (row) toggleNote(row, true); });
    filterGrimoire(false);
}

function refreshCatalog(fresh, resetPreview = false) {
    const current = grimoire.querySelector('#spell-catalog');
    const next = fresh.querySelector('#spell-catalog');
    const sourcesOpen = current.querySelector('.sb-source-picker')?.open;
    const listTop = current.querySelector('.sb-dialog-list').scrollTop;
    const previewTop = current.querySelector('.sb-dialog-preview')?.scrollTop || 0;
    current.replaceChildren(...next.childNodes);
    if (sourcesOpen && !resetPreview) current.querySelector('.sb-source-picker').open = true;
    current.querySelector('.sb-dialog-list').scrollTop = listTop;
    if (!resetPreview) current.querySelector('.sb-dialog-preview').scrollTop = previewTop;
}

function scheduleCatalogFilter(form, delay = 0) {
    const url = new URL(form.action);
    url.search = new URLSearchParams(new FormData(form)).toString();
    const revision = ++filterRevision;
    clearTimeout(filterTimer);
    const update = () => {
        if (revision !== filterRevision) return;
        if (busy) { filterTimer = setTimeout(update, 80); return; }
        run(async () => {
            const fresh = await fragment(url);
            if (revision !== filterRevision) return;
            catalogUrl = url;
            const current = grimoire.querySelector('#spell-catalog');
            const next = fresh.querySelector('#spell-catalog');
            const filters = current.querySelector('.sb-dialog-filters');
            for (const field of filters.elements) {
                if (field.type === 'checkbox') field.checked = url.searchParams.getAll(field.name).includes(field.value);
                else if (field.name && url.searchParams.has(field.name)) field.value = url.searchParams.get(field.name);
            }
            current.querySelector('.sb-dialog-catalog-body').replaceWith(next.querySelector('.sb-dialog-catalog-body'));
            current.querySelector('.sb-source-picker > summary').textContent = next.querySelector('.sb-source-picker > summary').textContent;
            const feedback = current.querySelector('.sb-dialog-feedback');
            if (feedback) feedback.hidden = true;
        });
    };
    filterTimer = setTimeout(update, delay);
}

function refreshDetail(fresh, preserve = false) {
    for (const id of ['spell-detail', 'spell-cast']) {
        const current = grimoire.querySelector(`#${id}`);
        const next = fresh.querySelector(`#${id}`);
        if (!next) continue;
        if (!current) { grimoire.append(next); continue; }
        const tab = current.querySelector('[data-tab][aria-selected="true"]')?.dataset.tab;
        const top = current.querySelector('.sb-book-scroll')?.scrollTop || 0;
        const same = current.dataset.spell === next.dataset.spell;
        current.dataset.spell = next.dataset.spell;
        current.replaceChildren(...next.childNodes);
        if (id === 'spell-detail' && preserve && same && tab) {
            selectTab(current, tab);
            current.querySelector('.sb-book-scroll').scrollTop = top;
        }
    }
}

async function run(action) {
    if (busy) return;
    busy = true;
    grimoire.setAttribute('aria-busy', 'true');
    try { await flushNotes(); await action(); }
    catch (error) { showMessage(error.message, true); }
    finally { busy = false; grimoire.removeAttribute('aria-busy'); }
}

function resetLoadout(form) {
    form.reset();
    form.action = form.dataset.storeUrl;
    form.elements._method.value = 'POST';
    form.querySelector('[data-loadout-save]').textContent = 'Salvar loadout';
    form.querySelectorAll('[data-loadout-row]').forEach(row => row.hidden = false);
}

function refreshAuxiliary(fresh, form) {
    for (const id of ['custom-slots', 'spell-loadouts']) {
        const current = grimoire.querySelector(`#${id}`);
        const next = fresh.querySelector(`#${id}`);
        if (!next) { current?.remove(); continue; }
        if (!current) { grimoire.append(next); continue; }
        if (!current.open) { current.replaceWith(next); continue; }
        if (id === 'spell-loadouts') {
            const saved = current.querySelector('.sb-loadout-saved');
            saved.replaceWith(next.querySelector('.sb-loadout-saved'));
            if (form.matches('.sb-loadout-form')) resetLoadout(form);
            current.querySelectorAll('[data-loadout-row] input').forEach(input => {
                const newInput = next.querySelector(`[data-loadout-row] input[value="${input.value}"]`);
                if (newInput) input.dataset.prepared = newInput.dataset.prepared;
            });
        }
    }
}

function openDialog(id) {
    const dialog = grimoire.querySelector(`#${id}`);
    if (dialog && !dialog.open) {
        dialog.showModal();
        if (id === 'spell-cast') renderCastPreview(dialog.querySelector('form'));
    }
}

async function loadDetail(url) {
    const fresh = await fragment(url);
    refreshDetail(fresh);
    const id = new URL(url).searchParams.has('cast') ? 'spell-cast' : 'spell-detail';
    openDialog(id);
}

grimoire.addEventListener('click', event => {
    const button = event.target.closest('button');
    const link = event.target.closest('a[href]');
    if (button?.hasAttribute('data-loadout-edit')) {
        const data = JSON.parse(button.dataset.loadoutEdit);
        const form = button.closest('dialog').querySelector('.sb-loadout-form');
        resetLoadout(form);
        form.action = data.url;
        form.elements._method.value = 'PATCH';
        form.elements.name.value = data.name;
        form.elements.description.value = data.description || '';
        form.querySelectorAll('[data-loadout-row] input').forEach(input => input.checked = data.ids.map(String).includes(input.value));
        form.querySelector('[data-loadout-save]').textContent = 'Salvar alterações';
    } else if (button?.hasAttribute('data-loadout-reset')) {
        resetLoadout(button.closest('form'));
    } else if (button?.hasAttribute('data-loadout-current')) {
        button.closest('form').querySelectorAll('[data-loadout-row] input').forEach(input => input.checked = input.dataset.prepared === '1');
    } else if (button?.id === 'prepared-filter') {
        button.setAttribute('aria-pressed', String(button.getAttribute('aria-pressed') !== 'true'));
        filterGrimoire();
    } else if (button?.hasAttribute('data-dialog-close')) {
        button.closest('dialog').close();
    } else if (button?.dataset.dialogOpen) {
        const id = button.dataset.dialogOpen;
        if (id === 'spell-cast') {
            const url = new URL(base); url.searchParams.set('spell', button.closest('dialog').dataset.spell); url.searchParams.set('cast', '1');
            run(async () => { const fresh = await fragment(url); const cast = fresh.querySelector('#spell-cast'); grimoire.querySelector('#spell-cast')?.remove(); grimoire.append(cast); openDialog(id); });
        } else if (id === 'spell-catalog') {
            run(async () => { refreshCatalog(await fragment(catalogUrl)); openDialog(id); });
        } else openDialog(id);
    } else if (button?.dataset.tab) {
        selectTab(button.closest('dialog'), button.dataset.tab);
    } else if (button?.hasAttribute('data-note-toggle')) {
        const row = button.closest('[data-spell-id]');
        const open = row.querySelector('[data-note-editor]').hidden;
        toggleNote(row, open);
        if (open) row.querySelector('textarea').focus();
    } else if (button?.dataset.sources) {
        button.closest('.sb-source-menu').querySelectorAll('input[name="sources[]"]').forEach(input => input.checked = button.dataset.sources === 'all');
        scheduleCatalogFilter(button.closest('form'));
    } else if (button?.dataset.resource) {
        const form = button.closest('form');
        form.querySelectorAll('[data-resource]').forEach(option => option.setAttribute('aria-pressed', String(option === button)));
        form.querySelector('[data-cast-resource]').value = button.dataset.resource;
        form.querySelector('[data-cast-slot]').value = button.dataset.slot || '';
        const upcast = form.querySelector('[data-upcast]');
        if (upcast) upcast.hidden = Number(button.dataset.level) <= Number(upcast.dataset.baseLevel);
        renderCastPreview(form);
    } else if (link && link.origin === location.origin && link.pathname === new URL(base).pathname && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
        event.preventDefault();
        const url = new URL(link.href);
        if (url.searchParams.has('catalog')) {
            run(async () => { catalogUrl = url; refreshCatalog(await fragment(url), true); });
        } else if (url.searchParams.has('spell')) run(() => loadDetail(url));
    }
});

grimoire.addEventListener('input', event => {
    if (event.target.id === 'grimoire-search') filterGrimoire();
    if (event.target.matches('.sb-dialog-filters input[type=search]')) scheduleCatalogFilter(event.target.form, 350);
    if (event.target.matches('[data-loadout-search]')) {
        const term = event.target.value.toLocaleLowerCase('pt-BR');
        event.target.closest('form').querySelectorAll('[data-loadout-row]').forEach(row => row.hidden = !row.dataset.name.toLocaleLowerCase('pt-BR').includes(term));
    }
    const form = event.target.closest('[data-note]');
    if (!form) return;
    const id = form.dataset.note;
    grimoire.querySelectorAll(`[data-note="${id}"]`).forEach(other => delete other.dataset.dirty);
    form.dataset.dirty = '1';
    form.querySelector('[data-note-status]').textContent = 'A salvar…';
    clearTimeout(noteTimers.get(id));
    noteTimers.set(id, setTimeout(() => saveNote(form).catch(error => showMessage(error.message, true)), 650));
});

grimoire.addEventListener('change', event => {
    if (event.target.matches('.sb-dialog-filters select, .sb-dialog-filters input[type=checkbox]')) scheduleCatalogFilter(event.target.form);
});

grimoire.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented) return;
    event.preventDefault();
    if (form.matches('.sb-dialog-filters')) { scheduleCatalogFilter(form); return; }
    if (form.matches('[data-note]')) { saveNote(form).catch(error => showMessage(error.message, true)); return; }
    const data = new FormData(form, event.submitter || undefined);
    const dialog = form.closest('dialog');
    run(async () => {
        if (form.method.toLowerCase() === 'get') {
            catalogUrl = new URL(form.action);
            catalogUrl.search = new URLSearchParams(data).toString();
            refreshCatalog(await fragment(catalogUrl), true);
            return;
        }
        const response = await request(form.action, {method: 'POST', body: data});
        const result = await response.json();
        if (form.matches('[data-cast-form], [data-close-after]') || dialog?.id === 'custom-slots') dialog.close();
        const catalog = grimoire.querySelector('#spell-catalog');
        const detail = grimoire.querySelector('#spell-detail');
        const url = catalog.open ? new URL(catalogUrl) : new URL(base);
        if (detail?.open) url.searchParams.set('spell', detail.dataset.spell);
        let fresh;
        try { fresh = await fragment(url); } catch (error) { throw new Error('Alteração salva, mas a atualização visual falhou. Abra novamente o grimório.'); }
        refreshMain(fresh);
        if (catalog.open) refreshCatalog(fresh);
        if (detail?.open) refreshDetail(fresh, true);
        refreshAuxiliary(fresh, form);
        showMessage(result.message || 'Atualizado.');
    });
});

const initial = new URL(location.href);
if (initial.searchParams.has('catalog')) catalogUrl = initial;
const auto = grimoire.querySelector('[data-auto-open]');
if (auto) openDialog(auto.id);
