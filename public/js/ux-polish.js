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
})();
