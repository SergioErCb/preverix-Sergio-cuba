(() => {
    const form = document.querySelector('[data-expediente-form]');
    if (!form) return;

    const indicator = document.querySelector('[data-dirty-indicator]');
    const client = form.querySelector('[data-client-select]');
    const country = form.querySelector('[data-country-field]');
    let dirty = false;

    const markDirty = () => {
        dirty = true;
        indicator.textContent = 'Cambios sin guardar';
    };

    form.addEventListener('input', markDirty);
    form.addEventListener('change', markDirty);

    client.addEventListener('change', () => {
        const selected = client.options[client.selectedIndex];
        if (selected && selected.dataset.country) country.value = selected.dataset.country;
        markDirty();
    });

    form.addEventListener('submit', () => {
        dirty = false;
        indicator.textContent = 'Guardando…';
    });

    window.addEventListener('beforeunload', (event) => {
        if (!dirty) return;
        event.preventDefault();
        event.returnValue = '';
    });
})();