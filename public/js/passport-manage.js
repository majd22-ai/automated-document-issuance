(() => {
    const allTabs = [...document.querySelectorAll('[data-manage-tab]')];
    const panels = [...document.querySelectorAll('[data-manage-panel]')];
    const tabPairs = new Map();
    for (const tab of allTabs) {
        const name = tab.dataset.manageTab;
        if (!name || tabPairs.has(name)) continue;

        const panel = panels.find(panel => panel.dataset.managePanel === name);
        if (panel) tabPairs.set(name, { tab, panel });
    }

    const tabs = [...tabPairs.values()].map(({ tab }) => tab);
    if (!tabs.length) return;

    const key = 'passport-manage-tab';
    const activate = (name) => {
        const pair = tabPairs.get(name);
        if (!pair) return;

        allTabs.forEach(t => {
            const active = t === pair.tab;
            t.setAttribute('aria-selected', active ? 'true' : 'false');
            t.tabIndex = active ? 0 : -1;
            t.classList.toggle('btn-primary', active);
            t.classList.toggle('btn-outline', !active);
        });
        panels.forEach(p => { p.hidden = p !== pair.panel; });
        try { sessionStorage.setItem(key, name); } catch {}
    };
    tabs.forEach(t => t.addEventListener('click', () => activate(t.dataset.manageTab)));

    const tabList = tabs[0].closest('[role="tablist"]');
    tabList?.addEventListener('keydown', event => {
        const index = tabs.indexOf(event.target);
        if (index === -1 || event.defaultPrevented || event.altKey || event.ctrlKey || event.metaKey) return;

        let nextIndex;
        switch (event.key) {
            case 'ArrowLeft':
            case 'ArrowRight': {
                const nextArrow = getComputedStyle(tabList).direction === 'rtl' ? 'ArrowLeft' : 'ArrowRight';
                const step = event.key === nextArrow ? 1 : -1;
                nextIndex = (index + step + tabs.length) % tabs.length;
                break;
            }
            case 'Home':
                nextIndex = 0;
                break;
            case 'End':
                nextIndex = tabs.length - 1;
                break;
            default:
                return;
        }

        event.preventDefault();
        const nextTab = tabs[nextIndex];
        activate(nextTab.dataset.manageTab);
        nextTab.focus();
    });

    const urlTab = new URLSearchParams(location.search).get('tab');
    let saved = null;
    try { saved = sessionStorage.getItem(key); } catch {}
    const initialTab = [urlTab, saved].find(name => tabPairs.has(name)) ?? tabs[0].dataset.manageTab;
    activate(initialTab);
})();


