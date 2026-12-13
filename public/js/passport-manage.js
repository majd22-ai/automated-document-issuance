(() => {
    const tabs = [...document.querySelectorAll('[data-manage-tab]')];
    const panels = [...document.querySelectorAll('[data-manage-panel]')];
    if (!tabs.length || !panels.length) return;
    const key = 'passport-manage-tab';
    const activate = (name) => {
        const chosen = panels.some(p => p.dataset.managePanel === name) ? name : 'offices';
        tabs.forEach(t => {
            const active = t.dataset.manageTab === chosen;
            t.setAttribute('aria-selected', active ? 'true' : 'false');
            t.classList.toggle('btn-primary', active);
            t.classList.toggle('btn-outline', !active);
        });
        panels.forEach(p => { p.hidden = p.dataset.managePanel !== chosen; });
        try { sessionStorage.setItem(key, chosen); } catch {}
    };
    tabs.forEach(t => t.addEventListener('click', () => activate(t.dataset.manageTab)));
    const urlTab = new URLSearchParams(location.search).get('tab');
    let saved = null;
    try { saved = sessionStorage.getItem(key); } catch {}
    activate(urlTab || saved || 'offices');
})();
