(() => {
    const page = document.querySelector('.tt-status-page');
    if (!page) return;

    // Move the original controls instead of duplicating names, IDs or values.
    // Both views therefore submit exactly the same form, including unsaved edits.
    const fields = [];
    page.querySelectorAll('[data-status-equipment]').forEach(row => {
        const card = page.querySelector(`[data-status-card="${row.dataset.statusEquipment}"]`);
        if (!card) return;
        row.querySelectorAll('[data-status-field]').forEach(cell => {
            const field = cell.dataset.statusField;
            const slot = card.querySelector(`[data-status-slot="${field}"]`);
            if (!slot) return;
            const control = document.createElement('div');
            control.append(...cell.childNodes);
            const input = control.querySelector('select, input:not([type="hidden"])');
            if (input) {
                if (!input.id) input.id = `status-card-${field}-${row.dataset.statusEquipment}`;
                card.querySelector(`label[for="status-card-${field}-${row.dataset.statusEquipment}"]`)
                    .htmlFor = input.id;
            }
            cell.append(control);
            fields.push({ cell, slot, control });
        });
    });

    function updateView() {
        const cards = page.dataset.displayView === 'cards';
        fields.forEach(({ cell, slot, control }) => (cards ? slot : cell).append(control));
    }
    updateView();
    new MutationObserver(updateView).observe(page, { attributes: true, attributeFilter: ['data-display-view'] });

    const selectAll = document.getElementById('selectAll');
    const selectAllCards = document.getElementById('selectAllCards');
    const selections = [...page.querySelectorAll('input[name="equipment_ids[]"]')];
    function updateSelection() {
        const count = selections.filter(input => input.checked).length;
        [selectAll, selectAllCards].filter(Boolean).forEach(input => {
            input.checked = selections.length > 0 && count === selections.length;
            input.indeterminate = count > 0 && count < selections.length;
        });
    }
    [selectAll, selectAllCards].filter(Boolean).forEach(input => {
        input.addEventListener('change', () => {
            selections.forEach(selection => { selection.checked = input.checked; });
            updateSelection();
        });
    });
    selections.forEach(input => input.addEventListener('change', updateSelection));
    updateSelection();
})();


(() => {
    const page = document.querySelector('.tt-status-page');
    const table = page && page.querySelector('.status-list-view');
    const bar = document.getElementById('statusFloatingScroll');
    if (!page || !table || !bar) return;
    const spacer = bar.querySelector('.status-floating-scroll-width');
    let syncing = false;

    function update() {
        const rect = table.getBoundingClientRect();
        const left = Math.max(0, rect.left);
        const right = Math.min(window.innerWidth, rect.right);
        const visible = page.dataset.displayView !== 'cards' && rect.bottom > 0 &&
            rect.top < window.innerHeight && right > left &&
            table.scrollWidth > table.clientWidth + 1;
        bar.hidden = !visible;
        if (!visible) return;
        bar.style.left = left + 'px';
        bar.style.width = (right - left) + 'px';
        spacer.style.width = (bar.clientWidth + table.scrollWidth - table.clientWidth) + 'px';
        bar.scrollLeft = table.scrollLeft;
    }
    table.addEventListener('scroll', () => {
        if (syncing) return;
        syncing = true; bar.scrollLeft = table.scrollLeft; syncing = false;
    });
    bar.addEventListener('scroll', () => {
        if (syncing) return;
        syncing = true; table.scrollLeft = bar.scrollLeft; syncing = false;
    });
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update);
    new MutationObserver(update).observe(page, { attributes: true, attributeFilter: ['data-display-view'] });
    if (window.ResizeObserver) {
        const observer = new ResizeObserver(update);
        observer.observe(table);
        const content = table.querySelector('table');
        if (content) observer.observe(content);
    }
    update();
})();
