(() => {
    const form = document.querySelector('[data-assertion-form]');
    if (!form) return;

    const recordSelector = form.querySelector('[data-record-selector]');
    const recordType = form.querySelector('[data-record-type]');
    const recordId = form.querySelector('[data-record-id]');
    const sourceSelector = form.querySelector('[name="fuente_id"]');

    const filterSources = (isSimulated) => {
        if (!sourceSelector) return;
        for (const option of sourceSelector.options) {
            if (!option.value) continue;
            const compatible = isSimulated
                ? option.dataset.demo === '1' && option.dataset.official !== '1'
                : option.dataset.official === '1' && option.dataset.demo !== '1';
            option.disabled = !compatible;
            option.hidden = !compatible;
        }

        const currentSource = sourceSelector.options[sourceSelector.selectedIndex];
        if (currentSource?.disabled) sourceSelector.value = '';
    };

    const synchronizeRecord = () => {
        if (!recordSelector || !recordType || !recordId) return;

        const [type = '', id = ''] = recordSelector.value.split(':');
        recordType.value = type;
        recordId.value = id;
        if (!id) return;

        const selected = recordSelector.options[recordSelector.selectedIndex];
        filterSources(selected?.dataset.simulated === '1');
    };

    recordSelector?.addEventListener('change', synchronizeRecord);
    if (recordSelector) {
        synchronizeRecord();
    } else {
        filterSources(form.dataset.recordSimulated === '1');
    }
})();