// "Try the API" form of the documentation pages: calls the API from the page, with the
// token that the visitor types. The token is not stored.
(() => {
    const MAX_LENGTH = 20000;

    document.querySelectorAll('[data-try-it]').forEach((form) => {
        const endpoint = form.querySelector('[data-try-endpoint]');
        const token = form.querySelector('[data-try-token]');
        const button = form.querySelector('button[type="submit"]');
        const result = form.querySelector('.try-it-result');
        const status = form.querySelector('.try-it-status');
        const url = form.querySelector('[data-try-url]');
        const body = form.querySelector('[data-try-body]');
        const note = form.querySelector('[data-try-truncated]');

        const showParameters = () => {
            form.querySelectorAll('[data-try-params]').forEach((group) => {
                const selected = Number(group.dataset.tryParams) === endpoint.selectedIndex;
                group.hidden = !selected;
                // The browser does not check the required fields of a disabled group.
                group.disabled = !selected;
            });
        };
        endpoint.addEventListener('change', showParameters);
        showParameters();

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            let path = endpoint.value;
            form.querySelectorAll(`[data-try-params="${endpoint.selectedIndex}"] input`).forEach((input) => {
                path = path.replace(`{${input.dataset.name}}`, () => encodeURIComponent(input.value.trim()));
            });

            button.disabled = true;
            result.hidden = false;
            note.hidden = true;
            body.textContent = '';
            url.textContent = `GET ${path}`;
            status.textContent = form.dataset.loading;
            const start = performance.now();
            try {
                const response = await fetch(path, {
                    headers: { Accept: 'application/json', Authorization: `Bearer ${token.value.trim()}` },
                    credentials: 'omit',
                    cache: 'no-store',
                });
                let content = await response.text();
                const details = [`HTTP ${response.status}`, `${Math.round(performance.now() - start)} ms`];
                const remaining = response.headers.get('X-RateLimit-Remaining');
                if (null !== remaining) {
                    details.push(`${form.dataset.remaining} ${remaining}`);
                }
                status.textContent = details.join(' · ');

                try {
                    content = JSON.stringify(JSON.parse(content), null, 2);
                } catch {
                    // Not JSON: the text is shown as is.
                }
                note.hidden = content.length <= MAX_LENGTH;
                body.textContent = content.slice(0, MAX_LENGTH);
            } catch {
                status.textContent = form.dataset.error;
            } finally {
                button.disabled = false;
            }
        });

        form.hidden = false;
    });
})();
