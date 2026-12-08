(() => {
    'use strict';

    const selector = document.querySelector('[data-source-selector]');
    if (!selector) return;

    const form = selector.closest('form');
    form?.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]');
        if (button) { button.disabled = true; button.textContent = 'Extrayendo y verificando…'; }
    });
    selector.addEventListener('change', () => {
        const url = new URL(window.location.href);
        url.searchParams.set('page', 'extract');
        if (selector.value) {
            url.searchParams.set('fuente_id', selector.value);
        } else {
            url.searchParams.delete('fuente_id');
        }
        window.location.assign(url.toString());
    });
})();
