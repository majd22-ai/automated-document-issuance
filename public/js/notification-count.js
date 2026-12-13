(() => {
  'use strict';
  const script = document.querySelector('script[data-count-url]');
  const badges = document.querySelectorAll('.gov-notification-count');
  const toast = document.querySelector('[data-notification-toast]');
  if (!script || !toast) return;
  if (script.dataset.pollingStarted) return;
  script.dataset.pollingStarted = 'true';
  let pending = false;
  let timer = null;
  let controller;
  let lastAttempt = -Infinity;
  let stopped = false;
  let hiding;
  const queue = [];
  const title = toast.querySelector('[data-toast-title]');
  const announcer = document.querySelector('[data-toast-announcer]');
  const storageKey = 'notification-cursor:' + script.dataset.notificationAccount;
  let cursor = { since: Number(script.dataset.notificationStart) };
  function restoreCursor() {
    try {
      const saved = JSON.parse(sessionStorage.getItem(storageKey));
      if (Number.isSafeInteger(saved?.since) && saved.since >= 0) {
        if (saved.since !== cursor.since || saved.after_id !== cursor.after_id) queue.length = 0;
        cursor = saved;
      } else {
        sessionStorage.setItem(storageKey, JSON.stringify(cursor));
      }
    } catch { /* Polling works without session storage. */ }
  }
  restoreCursor();

  function showNext() {
    if (stopped || !toast.hidden || !queue.length || document.visibilityState === 'hidden') return;
    const notification = queue.shift();
    cursor = { since: notification.timestamp, after_id: notification.id };
    try { sessionStorage.setItem(storageKey, JSON.stringify(cursor)); } catch { /* Keep the cursor in memory. */ }
    title.textContent = notification.title;
    toast.hidden = false;
    announcer.textContent = notification.title;
    hiding = setTimeout(() => {
      toast.hidden = true;
      announcer.textContent = '';
      showNext();
    }, 5000);
  }

  async function refresh() {
    if (stopped || pending || document.visibilityState === 'hidden' || Date.now() - lastAttempt < 2000) return;
    pending = true;
    lastAttempt = Date.now();
    controller = new AbortController();
    try {
      const url = new URL(script.dataset.countUrl, location.href);
      url.searchParams.set('account', script.dataset.notificationAccount);
      if (!queue.length) {
        for (const [key, value] of Object.entries(cursor)) url.searchParams.set(key, value);
      }
      const response = await fetch(url, { credentials: 'same-origin', headers: { Accept: 'application/json' }, cache: 'no-store', signal: controller.signal });
      if ([401, 403, 419].includes(response.status)) {
        stopped = true;
        pause();
        clearTimeout(hiding);
        toast.hidden = true;
        announcer.textContent = '';
        return;
      }
      if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) return;
      const result = await response.json();
      if (Number.isSafeInteger(result.unread) && result.unread >= 0) {
        for (const badge of badges) {
          badge.textContent = String(result.unread);
          badge.dataset.count = String(result.unread);
        }
      }
      if (Array.isArray(result.notifications)) {
        queue.push(...result.notifications);
        showNext();
      }
    } catch { /* Keep the current count when the network is unavailable. */ }
    finally { pending = false; }
  }
  function pause() {
    if (timer !== null) clearInterval(timer);
    timer = null;
    controller?.abort();
  }
  function resume() {
    if (stopped || document.visibilityState === 'hidden') return;
    if (timer === null) timer = setInterval(refresh, 15000);
    showNext();
    refresh();
  }
  document.addEventListener('visibilitychange', () => document.visibilityState === 'hidden' ? pause() : resume());
  window.addEventListener('pagehide', pause);
  window.addEventListener('pageshow', () => { restoreCursor(); resume(); });
  resume();
})();
