(function () {
    'use strict';

    const modal = document.querySelector('[data-requirements-modal]');
    if (!modal) {
        return;
    }

    const openModal = () => {
        modal.hidden = false;
        modal.style.display = 'flex';
        modal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        const closeBtn = modal.querySelector('[data-requirements-modal-close]');
        if (closeBtn) {
            closeBtn.focus();
        }
    };

    const closeModal = () => {
        modal.hidden = true;
        modal.style.display = 'none';
        modal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    };

    document.querySelectorAll('[data-requirements-modal-open]').forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            openModal();
        });
    });

    modal.querySelectorAll('[data-requirements-modal-close]').forEach((btn) => {
        btn.addEventListener('click', () => closeModal());
    });

    modal.addEventListener('click', (event) => {
        if (event.target === modal) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });

    const form = document.querySelector('form[data-has-unmet-requirements="1"]');
    if (!form) {
        return;
    }

    const finalBtn = form.querySelector('[data-request-final]');
    if (finalBtn) {
        finalBtn.addEventListener('click', (event) => {
            event.preventDefault();
            openModal();
        });
    }

    form.addEventListener('submit', (event) => {
        const submitter = event.submitter;
        // Allow saving a draft via explicit formaction buttons without blocking on unmet requirements
        if (submitter && submitter.hasAttribute('formaction')) {
            return;
        }
        event.preventDefault();
        openModal();
    });
})();
