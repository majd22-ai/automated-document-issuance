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

@pushOnce('scripts')
<script src="{{ asset('js/confirm-dialog.js') }}?v={{ filemtime(public_path('js/confirm-dialog.js')) }}" defer></script>
@endPushOnce