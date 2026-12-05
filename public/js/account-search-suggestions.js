(() => {
    document.querySelectorAll('[data-account-suggestions]').forEach(form => {
        const input = form.querySelector('input[name="search"]');
        const list = form.querySelector('[data-suggestions-list]');
        const status = form.querySelector('[data-suggestion-status]');
        if (!input || !list || !status) return;

        let timer;
        let pending;

        function clearSuggestions() {
            clearTimeout(timer);
            pending?.abort();
            pending = null;
            list.replaceChildren();
            list.hidden = true;
            status.textContent = '';
            status.classList.remove('is-visible');
        }

        async function loadSuggestions() {
            const query = input.value.trim();
            if (!query) return;

            pending = new AbortController();
            const { signal } = pending;
            const url = new URL(form.dataset.accountSuggestions, window.location.href);
            for (const [key, value] of new FormData(form).entries()) {
                if (typeof value === 'string') {
                    url.searchParams.set(key, value);
                }
            }

            try {
                const response = await fetch(url, {
                    signal,
                    headers: { Accept: 'application/json' },
                    cache: 'no-store',
                });
                if (!response.ok) throw new Error('Suggestions unavailable');

                const rows = await response.json();
                if (signal.aborted || input.value.trim() !== query) return;

                list.replaceChildren();
                for (const row of rows) {
                    const item = document.createElement('li');
                    const button = document.createElement('button');
                    button.type = 'button';

                    const name = document.createElement('strong');
                    name.textContent = row.name;
                    button.append(name);

                    if (row.meta) {
                        const meta = document.createElement('span');
                        meta.className = 'ops-suggestion-meta';
                        meta.textContent = row.meta;
                        button.append(meta);
                    }

                    button.addEventListener('click', () => {
                        input.value = row.name;
                        clearSuggestions();
                        form.requestSubmit();
                    });

                    item.append(button);
                    list.append(item);
                }

                list.hidden = rows.length === 0;
                status.textContent = rows.length
                    ? `الاقتراحات المتاحة: ${rows.length}`
                    : 'لا توجد أسماء مطابقة.';
                status.classList.toggle('is-visible', rows.length === 0);
            } catch (error) {
                if (!signal.aborted && error.name !== 'AbortError') {
                    status.textContent = 'تعذر تحميل الاقتراحات. يمكنك الضغط على تطبيق الفلاتر.';
                    status.classList.add('is-visible');
                }
            }
        }

        function schedule() {
            clearSuggestions();
            if (input.value.trim()) {
                timer = setTimeout(loadSuggestions, 220);
            }
        }

        input.addEventListener('input', event => {
            if (!event.isComposing) schedule();
        });
        input.addEventListener('compositionend', schedule);
        form.addEventListener('change', event => {
            if (event.target.matches('select')) clearSuggestions();
        });

        form.addEventListener('keydown', event => {
            if (event.key === 'Escape' && (!list.hidden || status.classList.contains('is-visible'))) {
                event.preventDefault();
                clearSuggestions();
                input.focus();
                return;
            }
            if (list.hidden) return;

            const buttons = [...list.querySelectorAll('button')];
            const index = buttons.indexOf(document.activeElement);
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                (buttons[index + 1] || buttons[0])?.focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                if (index <= 0) {
                    input.focus();
                } else {
                    buttons[index - 1]?.focus();
                }
            }
        });

        document.addEventListener('pointerdown', event => {
            if (!form.contains(event.target)) clearSuggestions();
        });
    });
})();
