document.addEventListener('DOMContentLoaded', () => {
  const input = document.getElementById('ab-portal-search');
  if (!input) return;

  const cards = Array.from(document.querySelectorAll('[data-ab-searchable]'));
  const empty = document.getElementById('ab-search-empty');

  const filterCards = () => {
    const q = input.value.trim().toLowerCase();
    let visible = 0;

    cards.forEach(card => {
      const hay = (card.getAttribute('data-ab-searchable') || card.textContent || '').toLowerCase();
      const matched = q === '' || hay.includes(q);
      card.classList.toggle('ab-hidden', !matched);
      if (matched) visible++;
    });

    if (empty) {
      empty.classList.toggle('is-visible', visible === 0 && q !== '');
    }
  };

  input.addEventListener('input', filterCards);

  const form = input.closest('form');
  form?.addEventListener('submit', event => {
    const q = input.value.trim();
    if (!q) {
      event.preventDefault();
      return;
    }
    const firstMatch = cards.find(card => !card.classList.contains('ab-hidden'));
    if (firstMatch && firstMatch.getAttribute('href')) {
      event.preventDefault();
      window.location.href = firstMatch.getAttribute('href');
    }
  });
});
