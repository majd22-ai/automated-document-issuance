(() => {
    const select = document.getElementById('driving-test-type');
    if (!select) return;
    const sync = () => {
        document.querySelectorAll('[data-test-scores]').forEach(panel => {
            const active = panel.dataset.testScores === select.value;
            panel.hidden = !active;
            panel.querySelectorAll('input,select,textarea').forEach(input => {
                input.disabled = !active;
            });
        });
    };
    select.addEventListener('change', sync);
    sync();
})();
