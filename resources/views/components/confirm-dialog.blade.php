@php
    $id = $id ?? 'confirm-dialog-' . uniqid();
    $title = $title ?? 'تأكيد الإجراء';
    $message = $message ?? 'هل أنت متأكد من تنفيذ هذا الإجراء؟';
    $confirmText = $confirmText ?? 'تأكيد';
    $cancelText = $cancelText ?? 'إلغاء';
    $confirmVariant = $confirmVariant ?? 'danger'; // danger, primary, warning
    $icon = $icon ?? '⚠';
@endphp

<dialog id="{{ $id }}" class="confirm-dialog" role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-message">
    <div class="confirm-dialog-backdrop" tabindex="-1"></div>
    <div class="confirm-dialog-panel" tabindex="-1">
        <header class="confirm-dialog-header">
            <span class="confirm-dialog-icon" aria-hidden="true">{{ $icon }}</span>
            <h3 id="{{ $id }}-title" class="confirm-dialog-title">{{ $title }}</h3>
            <button type="button" class="confirm-dialog-close" aria-label="إغلاق" data-confirm-close>
                <span aria-hidden="true">✕</span>
            </button>
        </header>
        <div class="confirm-dialog-body">
            <p id="{{ $id }}-message" class="confirm-dialog-message">{{ $message }}</p>
        </div>
        <footer class="confirm-dialog-footer">
            <button type="button" class="btn btn-outline confirm-dialog-cancel" data-confirm-cancel>{{ $cancelText }}</button>
            <button type="button" class="btn btn-{{ $confirmVariant }} confirm-dialog-confirm" data-confirm-ok>{{ $confirmText }}</button>
        </footer>
    </div>
</dialog>

@push('scripts')
<script>
(() => {
    const id = @json($id);
    const dialog = document.getElementById(id);
    if (!dialog || dialog.dataset.confirmReady) return;
    dialog.dataset.confirmReady = 'true';

    const closeBtn = dialog.querySelector('[data-confirm-close]');
    const cancelBtn = dialog.querySelector('[data-confirm-cancel]');
    const confirmBtn = dialog.querySelector('[data-confirm-ok]');
    const backdrop = dialog.querySelector('.confirm-dialog-backdrop');
    const panel = dialog.querySelector('.confirm-dialog-panel');
    const title = dialog.querySelector('.confirm-dialog-title');
    const messageElement = dialog.querySelector('.confirm-dialog-message');
    const defaults = {
        title: title.textContent,
        message: messageElement.textContent,
        confirmText: confirmBtn.textContent,
        cancelText: cancelBtn.textContent,
        confirmClass: confirmBtn.className,
    };
    const buttons = [closeBtn, cancelBtn, confirmBtn];
    let active = null;

    function finish(result, error) {
        if (!active) return;
        if (active.busy) setBusy(false);
        const { resolve, reject, opener } = active;
        active = null;
        if (opener?.isConnected) opener.focus();
        if (error) reject(error);
        else resolve(result);
    }

    function close(result, error) {
        if (!active || !dialog.open || active.busy) return;
        active.result = result;
        active.error = error;
        dialog.close();
    }

    function setBusy(busy) {
        active.busy = busy;
        for (const button of buttons) button.disabled = busy;
        if (busy) {
            dialog.setAttribute('aria-busy', 'true');
            panel.focus();
        } else {
            dialog.removeAttribute('aria-busy');
        }
    }

    dialog.addEventListener('close', () => finish(active?.result ?? false, active?.error));
    dialog.addEventListener('cancel', (event) => {
        event.preventDefault();
        close(false);
    });
    dialog.addEventListener('keydown', (event) => {
        if (event.key !== 'Tab') return;
        const available = buttons.filter(button => !button.disabled && button.getClientRects().length);
        const current = available.indexOf(document.activeElement);
        const edge = event.shiftKey ? 0 : available.length - 1;
        if (current !== -1 && current !== edge) return;
        event.preventDefault();
        const next = event.shiftKey ? available.at(-1) : available[0];
        (next ?? panel).focus();
    });

    dialog.addEventListener('click', async (event) => {
        if (!active || active.busy) return;
        if (event.target === dialog || event.target === backdrop || event.target.closest('[data-confirm-close], [data-confirm-cancel]')) {
            close(false);
        } else if (event.target.closest('[data-confirm-ok]')) {
            if (!active.onConfirm) {
                close(true);
                return;
            }
            const operation = active;
            setBusy(true);
            try {
                await operation.onConfirm();
                if (active !== operation) return;
                setBusy(false);
                close(true);
            } catch (error) {
                if (active !== operation) return;
                setBusy(false);
                close(false, error instanceof Error ? error : new Error(String(error)));
            }
        }
    });

    window['confirm_' + id] = function(message, options = {}) {
        if (active || dialog.open) return Promise.resolve(false);
        title.textContent = options.title ?? defaults.title;
        messageElement.textContent = message ?? defaults.message;
        confirmBtn.textContent = options.confirmText ?? defaults.confirmText;
        cancelBtn.textContent = options.cancelText ?? defaults.cancelText;
        confirmBtn.className = defaults.confirmClass;
        if (['danger', 'primary', 'warning'].includes(options.variant)) {
            for (const variant of ['danger', 'primary', 'warning']) confirmBtn.classList.remove('btn-' + variant);
            confirmBtn.classList.add('btn-' + options.variant);
        }

        return new Promise((resolve, reject) => {
            active = { resolve, reject, opener: options.opener ?? document.activeElement, onConfirm: options.onConfirm, busy: false };
            try {
                dialog.showModal();
                cancelBtn.focus();
            } catch (error) {
                finish(false, error);
            }
        });
    };
})();
</script>
@endpush