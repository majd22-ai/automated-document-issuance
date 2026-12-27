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

    // 5. Styled photo upload card with live thumbnail preview and drag & drop
    document.querySelectorAll('[data-sim-photo-upload]').forEach(function (wrap) {
      var input = wrap.querySelector('input[type="file"]');
      var preview = wrap.querySelector('[data-sim-photo-preview]');
      var statusEl = wrap.querySelector('[data-sim-photo-status]');
      var btnEl = wrap.querySelector('[data-sim-photo-btn]');
      if (!input) return;

      var renderFile = function (file) {
        if (!file) return;
        wrap.classList.add('has-file');
        var kb = Math.max(1, Math.round(file.size / 1024));
        if (statusEl) {
          statusEl.textContent = 'تم اختيار الصورة: ' + file.name + ' (' + kb + ' كيلوبايت)';
        }
        if (btnEl) {
          btnEl.textContent = 'تغيير الصورة';
        }
        if (preview && /^image\//.test(file.type)) {
          var reader = new FileReader();
          reader.onload = function (ev) {
            preview.innerHTML = '';
            var img = document.createElement('img');
            img.src = ev.target.result;
            img.alt = 'معاينة الصورة الشخصية المختارة';
            preview.appendChild(img);
          };
          reader.readAsDataURL(file);
        }
      };

      input.addEventListener('change', function () {
        if (input.files && input.files[0]) {
          renderFile(input.files[0]);
        }
      });

      ['dragenter', 'dragover'].forEach(function (evt) {
        wrap.addEventListener(evt, function (e) {
          e.preventDefault();
          wrap.classList.add('is-dragover');
        });
      });

      ['dragleave', 'drop'].forEach(function (evt) {
        wrap.addEventListener(evt, function (e) {
          e.preventDefault();
          wrap.classList.remove('is-dragover');
        });
      });

      wrap.addEventListener('drop', function (e) {
        if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files[0]) {
          try {
            input.files = e.dataTransfer.files;
          } catch (err) {}
          renderFile(e.dataTransfer.files[0]);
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
