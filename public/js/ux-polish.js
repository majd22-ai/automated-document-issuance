/* Progressive non-blocking submit loading feedback (CSP-safe). */
(function () {
  'use strict';

  document.addEventListener('submit', function (event) {
    var form = event.target;
    if (!form || form.tagName !== 'FORM') {
      return;
    }
    if (event.defaultPrevented) {
      return;
    }
    var method = (form.getAttribute('method') || 'get').toLowerCase();
    if (method === 'dialog' || form.hasAttribute('data-no-loading') || form.closest('[data-portal-demo]')) {
      return;
    }
    if (form.hasAttribute('data-confirm-form')) {
      return;
    }
    if (typeof form.checkValidity === 'function' && !form.hasAttribute('novalidate') && !form.checkValidity()) {
      return;
    }

    var submitter = event.submitter || form.querySelector('button[type="submit"], input[type="submit"]');
    if (!submitter || submitter.disabled || submitter.classList.contains('postal-submit-btn')) {
      return;
    }

    submitter.classList.add('is-loading');
    submitter.setAttribute('aria-busy', 'true');

    // Safety reset in case navigation is cancelled or stays on the same page
    window.setTimeout(function () {
      submitter.classList.remove('is-loading');
      submitter.removeAttribute('aria-busy');
    }, 8000);
  });

  /* Offline / Online status banner (CSP-safe) */
  var offlineBanner = null;
  function updateNetworkBanner() {
    if (!navigator.onLine) {
      if (!offlineBanner) {
        offlineBanner = document.createElement('div');
        offlineBanner.className = 'ux-offline-banner';
        offlineBanner.setAttribute('role', 'status');
        offlineBanner.setAttribute('aria-live', 'polite');
        offlineBanner.textContent = 'انقطع الاتصال بالشبكة — يرجى التحقق من الاتصال قبل إرسال الطلبات.';
        document.body.prepend(offlineBanner);
      }
    } else if (offlineBanner) {
      offlineBanner.remove();
      offlineBanner = null;
    }
  }
  window.addEventListener('offline', updateNetworkBanner);
  window.addEventListener('online', updateNetworkBanner);
  if (typeof navigator !== 'undefined' && navigator.onLine === false) {
    updateNetworkBanner();
  }

  /* Unsaved changes guard for long forms & wizards */
  var dirtyForm = false;
  var submitting = false;
  document.addEventListener('input', function (event) {
    var form = event.target && event.target.form;
    if (!form || form.hasAttribute('data-no-unsaved-guard')) return;
    var method = (form.getAttribute('method') || 'get').toLowerCase();
    if (method === 'get' || method === 'dialog') return;
    if (form.querySelectorAll('input:not([type="hidden"]), select, textarea').length >= 3) {
      dirtyForm = true;
    }
  });
  document.addEventListener('submit', function () {
    submitting = true;
    dirtyForm = false;
  }, true);
  window.addEventListener('beforeunload', function (event) {
    if (dirtyForm && !submitting) {
      event.preventDefault();
      event.returnValue = '';
    }
  });
})();
