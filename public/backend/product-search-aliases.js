(function () {
    'use strict';

    const modal = document.getElementById('productSearchAliasesModal');
    if (!modal) return;

    const form = document.getElementById('product-search-aliases-form');
    const title = document.getElementById('product-search-aliases-name');
    const input = document.getElementById('product-search-aliases');
    const status = document.getElementById('product-search-aliases-status');
    const submit = form.querySelector('button[type="submit"]');
    let currentLoad;
    let saveUrl;
    let saving = false;

    function message(text, error = false) {
        status.textContent = text;
        status.classList.toggle('text-danger', error);
    }

    modal.addEventListener('show.bs.modal', async (event) => {
        const button = event.relatedTarget;
        if (!button?.dataset.aliasesUrl) {
            event.preventDefault();
            return;
        }

        title.textContent = button.dataset.productName;
        input.value = '';
        input.disabled = true;
        submit.disabled = true;
        saveUrl = button.dataset.saveUrl;
        message('Loading tags…');
        currentLoad?.abort();
        const request = new AbortController();
        currentLoad = request;

        try {
            const response = await fetch(button.dataset.aliasesUrl, {
                signal: request.signal,
                headers: {Accept: 'application/json'},
            });
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (request.signal.aborted) return;

            input.value = data.aliases;
            input.disabled = false;
            submit.disabled = false;
            message('');
        } catch (_) {
            if (!request.signal.aborted) message('Could not load tags. Close this window and try again.', true);
        }
    });

    modal.addEventListener('hide.bs.modal', (event) => {
        if (saving) {
            event.preventDefault();
        } else {
            currentLoad?.abort();
        }
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submit.disabled || saving || !saveUrl) return;

        saving = true;
        submit.disabled = true;
        const aliases = input.value;
        input.readOnly = true;
        message('Saving tags…');

        try {
            const response = await fetch(saveUrl, {
                method: 'PATCH',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
                body: JSON.stringify({aliases}),
            });
            const data = await response.json();
            if (!response.ok) {
                throw new Error(data.errors?.aliases?.[0] || data.message || 'Could not save tags.');
            }

            input.value = data.aliases;
            message('Tags saved.');
        } catch (error) {
            message(error instanceof SyntaxError ? 'Could not save tags.' : error.message, true);
        } finally {
            saving = false;
            input.readOnly = false;
            submit.disabled = false;
        }
    });
}());
