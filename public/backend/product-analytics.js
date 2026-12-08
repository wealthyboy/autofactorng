(() => {
    async function load(target) {
        target.setAttribute('aria-busy', 'true');
        const controller = new AbortController();
        const timer = setTimeout(() => controller.abort(), 45000);
        try {
            const response = await fetch(target.dataset.url, {headers:{Accept:'text/html','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin',cache:'no-store',signal:controller.signal});
            if (!response.ok) throw new Error('Request failed');
            target.innerHTML = await response.text();
        } catch (_) {
            target.innerHTML = '<div class="card p-4 text-center">Unable to load this section. <button type="button" class="btn btn-outline-dark mt-2">Retry</button></div>';
            target.querySelector('button').addEventListener('click', () => load(target));
        } finally { clearTimeout(timer); target.setAttribute('aria-busy', 'false'); }
    }
    document.querySelectorAll('[data-product-analytics]').forEach(load);
})();
