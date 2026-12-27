@props([
    'variant' => 'neutral',
])
@php
    $variantClass = match ($variant) {
        'success', 'met', 'passed', 'ok' => 'req-badge--success',
        'danger', 'failed', 'unmet', 'error', 'blocked' => 'req-badge--danger',
        'warning', 'review', 'pending', 'needs_review' => 'req-badge--warning',
        default => 'req-badge--neutral',
    };
@endphp
<span {{ $attributes->merge(['class' => 'req-badge '.$variantClass]) }}>{{ $slot }}</span>
