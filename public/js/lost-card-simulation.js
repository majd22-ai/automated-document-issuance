/* CSP-safe interactive script for Lost Card Simulation & OTP modal. */
(function () {
  'use strict';

  function copyText(text, statusEl, message) {
    var done = function () {
      if (statusEl) {
        statusEl.textContent = message || 'تم النسخ بنجاح';
      }
    };
    if (navigator.clipboard && navigator.clipboard.writeText) {
      navigator.clipboard.writeText(text).then(done).catch(function () {
        fallbackCopy(text);
        done();
      });
    } else {
      fallbackCopy(text);
      done();
    }
  }

  function fallbackCopy(text) {
    var ta = document.createElement('textarea');
    ta.value = text;
    ta.setAttribute('readonly', '');
    ta.style.position = 'fixed';
    ta.style.opacity = '0';
    document.body.appendChild(ta);
    ta.select();
    try {
      document.execCommand('copy');
    } catch (e) {}
    document.body.removeChild(ta);
  }

  function init() {
    // 1. Copy buttons with live status announcements
    document.querySelectorAll('[data-sim-copy]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var value = btn.getAttribute('data-sim-copy') || '';
        var msg = btn.getAttribute('data-sim-copy-msg') || 'تم النسخ بنجاح';
        var statusId = btn.getAttribute('data-sim-copy-status');
        var statusEl = statusId ? document.getElementById(statusId) : null;
        copyText(value, statusEl, msg);
      });
    });

    // 2. Print buttons
    document.querySelectorAll('[data-sim-print]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        window.print();
      });
    });

    // 3. Toggle additional details when circumstances === 'other'
    var circSelect = document.getElementById('loss_circumstances');
    var extraWrap = document.querySelector('[data-sim-extra-details]');
    if (circSelect && extraWrap) {
      var syncExtra = function () {
        var show = circSelect.value === 'other' || (extraWrap.querySelector('textarea') && extraWrap.querySelector('textarea').value.trim() !== '');
        extraWrap.hidden = !show;
      };
      circSelect.addEventListener('change', syncExtra);
      syncExtra();
    }

    // 4. Open modal dialogs marked data-sim-open-dialog
    document.querySelectorAll('dialog[data-sim-open-on-load]').forEach(function (dlg) {
      if (typeof dlg.showModal === 'function' && !dlg.open) {
        try {
          dlg.showModal();
        } catch (e) {
          dlg.setAttribute('open', '');
        }
      }
    });

    document.querySelectorAll('[data-sim-open-modal]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-sim-open-modal');
        var dlg = id ? document.getElementById(id) : null;
        if (dlg && typeof dlg.showModal === 'function') {
          dlg.showModal();
        }
      });
    });

    document.querySelectorAll('[data-sim-close-modal]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var dlg = btn.closest('dialog');
        if (dlg && typeof dlg.close === 'function') {
          dlg.close();
        }
      });
    });
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }
})();
