document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.querySelector('.gov-nav-toggle');
  const links = document.querySelector('.gov-nav-links');
  const dropdowns = document.querySelectorAll('.gov-nav-dropdown');

  function closeDropdowns() {
    dropdowns.forEach(item => {
      item.classList.remove('is-open');
      item.querySelector('button')?.setAttribute('aria-expanded', 'false');
    });
  }

  toggle?.addEventListener('click', () => {
    const open = links.classList.toggle('is-open');
    toggle.setAttribute('aria-expanded', String(open));
    if (!open) closeDropdowns();
  });

  dropdowns.forEach(item => {
    item.querySelector('button')?.addEventListener('click', () => {
      const open = !item.classList.contains('is-open');
      closeDropdowns();
      item.classList.toggle('is-open', open);
      item.querySelector('button').setAttribute('aria-expanded', String(open));
    });
  });

  document.addEventListener('click', event => {
    if (!event.target.closest('.gov-nav-dropdown')) closeDropdowns();

    if (!event.target.closest('.gov-main-nav')) {
      links?.classList.remove('is-open');
      toggle?.setAttribute('aria-expanded', 'false');
    }
  });

  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;

    const dropdown = document.activeElement?.closest('.gov-nav-dropdown.is-open');
    closeDropdowns();

    if (dropdown) {
      dropdown.querySelector('button')?.focus();
    } else if (links?.classList.contains('is-open')) {
      links.classList.remove('is-open');
      toggle?.setAttribute('aria-expanded', 'false');
      toggle?.focus();
    }
  });

  document.addEventListener('click', event => {
    const trigger = event.target.closest('[data-open-dialog]');
    if (trigger) {
      const dialog = document.getElementById(trigger.getAttribute('data-open-dialog'));
      if (dialog && typeof dialog.showModal === 'function') {
        dialog.showModal();
      }
    }
  });

  document.querySelectorAll('dialog[data-open-on-load]').forEach(dialog => {
    dialog.showModal?.();
    dialog.addEventListener('close', () => {
      const url = new URL(location.href);
      url.searchParams.delete(dialog.dataset.dialogQuery);
      history.replaceState(history.state, '', url);
    });
  });

  const bcModal = document.getElementById('bc-restrict-modal');
  if (bcModal) {
    const allowedCodes = ['identity-first-issue', 'birth-certificate-first-issue'];
    const isRestricted = href => {
      if (!href || href === '#') return false;
      const match = href.match(/\/services\/catalog\/([^?#\/]+)/);
      if (match) return allowedCodes.indexOf(match[1]) === -1;
      if (/\/services\/(passports|driving-licenses)(\/|$)/.test(href)) return true;
      if (/\/services\/identity\/(renewal|lost-replacement)/.test(href)) return true;
      return false;
    };

    document.addEventListener('click', event => {
      if (event.target.closest('[data-close-bc-modal]')) {
        bcModal.style.display = 'none';
        return;
      }
      const anchor = event.target.closest('a[href]');
      if (anchor && isRestricted(anchor.getAttribute('href'))) {
        event.preventDefault();
        bcModal.style.display = 'flex';
      }
    });

    bcModal.addEventListener('click', event => {
      if (event.target === bcModal) bcModal.style.display = 'none';
    });

    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') bcModal.style.display = 'none';
    });
  }

  document.querySelectorAll('[data-demo-form]').forEach(form => {
    form.addEventListener('submit', event => {
      event.preventDefault();
      const result = form.querySelector('[data-demo-result]');
      if (result) {
        result.textContent = 'تمت معاينة إرسال النموذج بنجاح. هذه واجهة عرض تجريبية فقط ولا يتم إرسال البيانات إلى جهة فعلية.';
      }
    });
  });
});
