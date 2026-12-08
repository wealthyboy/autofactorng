(() => {
    const gallery = document.querySelector('[data-product-image-layout]');
    if (!gallery) return;
    const form = gallery.closest('form');
    const box = gallery.closest('.j-drop');
    const picker = box?.querySelector('.upload_input');
    if (box && picker) {
        box.addEventListener('click', event => {
            if (event.target.closest('.j-complete, button, input, select, textarea')) return;
            if (event.target.closest('a') && !event.target.closest('.upload-text')) return;
            event.preventDefault(); event.stopPropagation(); picker.click();
        });
    }

    const fields = document.createElement('div');
    fields.hidden = true;
    form.append(fields);
    let selected = gallery.querySelector('[data-image-default]')?.dataset.imageKey;
    let dragged = null;
    const cards = () => [...gallery.querySelectorAll(':scope > .j-complete')].filter(card => !card.classList.contains('j-loading'));
    const input = (name, value) => {
        const node = document.createElement('input');
        node.type = 'hidden'; node.name = name; node.value = value; fields.append(node);
    };
    function refresh() {
        observer.disconnect();
        const prompt = box?.querySelector('.upload-text');
        if (prompt) { prompt.hidden = cards().length > 0; prompt.classList.toggle('hide', cards().length > 0); }
        const ready = cards().filter(card => {
            if (!card.dataset.imageKey) {
                const upload = card.querySelector('.stored_image_url');
                if (upload) card.dataset.imageKey = 'upload:' + upload.value;
            }
            return !!card.dataset.imageKey;
        });
        if (!ready.some(card => card.dataset.imageKey === selected)) selected = ready[0]?.dataset.imageKey;
        fields.replaceChildren();
        ready.forEach((card, index) => {
            card.draggable = true;
            card.classList.add('product-sortable-image');
            if (!card.querySelector('.product-image-controls')) {
                const controls = document.createElement('div'); controls.className = 'product-image-controls';
                [['previous', '←', 'Move image earlier'], ['next', '→', 'Move image later'], ['default', 'Set default', 'Use as default product image']].forEach(([action, text, label]) => {
                    const button = document.createElement('button'); button.type = 'button'; button.dataset.imageAction = action;
                    button.textContent = text; button.title = label; button.setAttribute('aria-label', label); controls.append(button);
                });
                card.append(controls);
                card.querySelectorAll('img').forEach(img => img.draggable = false);
            }
            const button = card.querySelector('[data-image-action="default"]');
            const isDefault = selected === card.dataset.imageKey;
            button.textContent = isDefault ? '★ Default' : 'Set default';
            button.setAttribute('aria-pressed', String(isDefault));
            card.querySelector('[data-image-action="previous"]').disabled = index === 0;
            card.querySelector('[data-image-action="next"]').disabled = index === ready.length - 1;
            input('image_layout[]', card.dataset.imageKey);
        });
        if (selected) input('default_image', selected);
        observer.observe(gallery, {childList: true, subtree: true});
    }
    const observer = new MutationObserver(refresh);
    gallery.addEventListener('click', event => {
        const button = event.target.closest('[data-image-action]'); if (!button) return;
        event.preventDefault(); event.stopPropagation();
        const card = button.closest('.j-complete'), items = cards(), index = items.indexOf(card);
        if (button.dataset.imageAction === 'default') selected = card.dataset.imageKey;
        if (button.dataset.imageAction === 'previous' && index > 0) gallery.insertBefore(card, items[index - 1]);
        if (button.dataset.imageAction === 'next' && index < items.length - 1) gallery.insertBefore(items[index + 1], card);
        refresh();
    });
    gallery.addEventListener('dragstart', event => {
        dragged = event.target.closest('.product-sortable-image'); if (!dragged) return;
        event.dataTransfer.effectAllowed = 'move'; event.dataTransfer.setData('text/plain', dragged.dataset.imageKey);
    });
    gallery.addEventListener('dragover', event => {
        if (!dragged) return; event.preventDefault(); event.dataTransfer.dropEffect = 'move';
    });
    gallery.addEventListener('drop', event => {
        if (!dragged) return; event.preventDefault();
        const target = event.target.closest('.product-sortable-image');
        if (target && target !== dragged) {
            const items = cards(); gallery.insertBefore(dragged, items.indexOf(dragged) < items.indexOf(target) ? target.nextSibling : target);
        }
        dragged = null; refresh();
    });
    gallery.addEventListener('dragend', () => { dragged = null; });
    form.addEventListener('submit', refresh, true);
    refresh();
})();
