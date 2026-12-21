(() => {
    const root = document.querySelector('[data-catalog-root]');
    if (!root) return;

    const searchInput = root.querySelector('[data-catalog-search]');
    const sectorButtons = Array.from(root.querySelectorAll('[data-catalog-sector]'));
    const sections = Array.from(root.querySelectorAll('[data-catalog-section]'));
    const cards = Array.from(root.querySelectorAll('[data-catalog-card]'));
    const countEl = root.querySelector('[data-catalog-count]');
    const emptyEl = root.querySelector('[data-catalog-empty]');
    const resetBtn = root.querySelector('[data-catalog-reset]');

    let activeSector = 'all';

    function normalizeArabic(text) {
        return String(text || '')
            .toLowerCase()
            .replace(/[\u064B-\u065F\u0670]/g, '')
            .replace(/[أإآ]/g, 'ا')
            .replace(/ة/g, 'ه')
            .replace(/ى/g, 'ي')
            .replace(/\s+/g, ' ')
            .trim();
    }

    const indexedCards = cards.map((card) => ({
        el: card,
        sector: card.dataset.sector || '',
        haystack: normalizeArabic(card.dataset.searchText || card.textContent || ''),
    }));

    function applyFilter() {
        const query = normalizeArabic(searchInput ? searchInput.value : '');
        let visibleCount = 0;

        for (const item of indexedCards) {
            const sectorMatch = activeSector === 'all' || item.sector === activeSector;
            const queryMatch = query === '' || item.haystack.includes(query);
            const show = sectorMatch && queryMatch;
            item.el.hidden = !show;
            if (show) visibleCount += 1;
        }

        for (const section of sections) {
            const secKey = section.dataset.catalogSection || '';
            const secCards = Array.from(section.querySelectorAll('[data-catalog-card]'));
            const hasVisibleCard = secCards.some((c) => !c.hidden);
            const hasToolsOnly = secCards.length === 0 && (activeSector === 'all' || activeSector === secKey) && query === '';
            section.hidden = !(hasVisibleCard || hasToolsOnly);
        }

        if (countEl) {
            countEl.textContent = `المعروض: ${visibleCount} من ${indexedCards.length} خدمة`;
        }
        if (emptyEl) {
            emptyEl.hidden = visibleCount > 0 || (query === '' && activeSector === 'all');
        }
    }

    for (const btn of sectorButtons) {
        btn.addEventListener('click', () => {
            activeSector = btn.dataset.catalogSector || 'all';
            for (const other of sectorButtons) {
                const isCurrent = other === btn;
                other.classList.toggle('is-active', isCurrent);
                other.setAttribute('aria-pressed', isCurrent ? 'true' : 'false');
            }
            applyFilter();
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
    }

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            activeSector = 'all';
            if (searchInput) searchInput.value = '';
            for (const btn of sectorButtons) {
                const isAll = btn.dataset.catalogSector === 'all';
                btn.classList.toggle('is-active', isAll);
                btn.setAttribute('aria-pressed', isAll ? 'true' : 'false');
            }
            applyFilter();
            if (searchInput) searchInput.focus();
        });
    }

    applyFilter();
})();
