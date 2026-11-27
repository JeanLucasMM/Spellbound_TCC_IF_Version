(() => {
    const key = 'spellbound-tcc-theme';
    const root = document.documentElement;
    let theme = 'light';

    try {
        if (localStorage.getItem(key) === 'dark') theme = 'dark';
    } catch (_) {}

    function apply() {
        root.dataset.sbTheme = theme;
        root.classList.toggle('dark', theme === 'dark');
        const toggle = document.querySelector('[data-sb-theme-toggle]');
        if (!toggle) return;
        toggle.setAttribute('aria-pressed', String(theme === 'dark'));
        const label = toggle.querySelector('[data-sb-theme-label]');
        if (label) label.textContent = theme === 'dark' ? 'Modo claro' : 'Modo escuro';
    }

    apply();

    document.addEventListener('DOMContentLoaded', () => {
        apply();
        document.querySelector('[data-sb-theme-toggle]')?.addEventListener('click', () => {
            theme = theme === 'dark' ? 'light' : 'dark';
            try { localStorage.setItem(key, theme); } catch (_) {}
            apply();
        });
    });
})();
