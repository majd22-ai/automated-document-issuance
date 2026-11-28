const test = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');
const badgeSource = fs.readFileSync('public/js/notification-count.js', 'utf8');
const workspaceSource = fs.readFileSync('public/js/operations-workspace.js', 'utf8');
const tick = () => new Promise(setImmediate);
function inboxEnvironment(badge, options = {}) {
  const title = {};
  const announcement = {};
  const toast = { hidden: true, querySelector: () => title };
  const node = { dataset: { countUrl: '/notifications/unread-count', notificationStart: '100', notificationAccount: '5' } };
  const document = {
    visibilityState: 'visible', querySelectorAll: () => badge ? [badge] : [], addEventListener() {},
    querySelector: selector => ({ '[data-notification-toast]': toast, '[data-toast-announcer]': announcement }[selector] ?? node),
  };
  return { toast, title, announcement, context: { document, window: { addEventListener() {} }, location: { href: 'http://localhost/' },
    URL, AbortController, setInterval() {}, ...options } };
}

test('poll refreshes the existing badge text without changing header appearance', async () => {
  const badge = { textContent: '0', className: 'gov-notification-count', style: 'original' };
  let calls = 0;
  let interval;
  const { context } = inboxEnvironment(badge, { fetch: async (url, options) => {
    calls++;
    assert.equal(url.pathname, '/notifications/unread-count');
    assert.equal(url.searchParams.get('since'), '100');
    assert.equal(options.credentials, 'same-origin');
    return { ok: true, headers: { get: () => 'application/json' }, json: async () => ({ unread: 7 }) };
  }, setInterval: (callback, ms) => { interval = callback; assert.equal(ms, 15000); } });
  vm.runInNewContext(badgeSource, context);
  await tick();
  assert.equal(badge.textContent, '7');
  assert.equal(badge.className, 'gov-notification-count');
  assert.equal(badge.style, 'original');
  context.document.visibilityState = 'hidden';
  await interval();
  assert.equal(calls, 1);
});

test('missing notification component causes no background request', () => {
  vm.runInNewContext(badgeSource, { document: { querySelector: () => null, querySelectorAll: () => [] }, fetch: () => { throw new Error('Unexpected request'); } });
});

test('failed polling preserves the displayed count', async () => {
  const badge = { textContent: '4' };
  vm.runInNewContext(badgeSource, inboxEnvironment(badge, { fetch: async () => { throw new Error('Offline'); } }).context);
  await tick();
  assert.equal(badge.textContent, '4');
});

test('new notifications display individually for five seconds and persist their position', async () => {
  const timeouts = [];
  const state = new Map();
  const { context, toast, title, announcement } = inboxEnvironment(null, {
    sessionStorage: { getItem: key => state.get(key) ?? null, setItem: (key, value) => state.set(key, value) },
    setTimeout(callback, duration) { assert.equal(duration, 5000); timeouts.push(callback); },
    fetch: async () => ({ ok: true, headers: { get: () => 'application/json' }, json: async () => ({
      unread: 2, notifications: [{ id: 'first', timestamp: 101, title: 'الأول' }, { id: 'second', timestamp: 101, title: 'الثاني' }],
    }) }),
  });
  vm.runInNewContext(badgeSource, context);
  await tick();
  assert.equal(toast.hidden, false);
  assert.equal(title.textContent, 'الأول');
  assert.equal(announcement.textContent, 'الأول');
  timeouts.shift()();
  assert.equal(title.textContent, 'الثاني');
  timeouts.shift()();
  assert.equal(toast.hidden, true);
  assert.equal(JSON.parse(state.get('notification-cursor:5')).after_id, 'second');
});

test('workspace submit feedback respects cancellation and preserves command submitter values', async () => {
  let onSubmit;
  const appended = [];
  const form = { dataset: {}, getAttribute: () => 'POST', addEventListener: (_, callback) => { onSubmit = callback; }, append: value => appended.push(value) };
  const workspace = { querySelectorAll: selector => selector === 'form' ? [form] : [] };
  const button = { value: 'approve', attributes: {}, setAttribute(key, value) { this.attributes[key] = value; }, removeAttribute() {} };
  vm.runInNewContext(workspaceSource, { document: { querySelector: () => workspace, getElementById: () => null, createElement: () => ({ setAttribute() {}, remove() {} }) }, window: { addEventListener() {} }, queueMicrotask, setTimeout() {} });
  const cancelled = { defaultPrevented: false, submitter: button };
  onSubmit(cancelled);
  cancelled.defaultPrevented = true;
  await tick();
  assert.equal(form.dataset.opsSubmitting, undefined);
  onSubmit({ defaultPrevented: false, submitter: button });
  await tick();
  assert.equal(form.dataset.opsSubmitting, 'true');
  assert.equal(button.value, 'approve');
  assert.equal(button.disabled, undefined);
  assert.equal(appended.length, 1);
  let prevented = false;
  onSubmit({ defaultPrevented: false, preventDefault() { prevented = true; } });
  assert.equal(prevented, true);
});
