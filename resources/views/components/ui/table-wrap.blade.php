@props([
    'label' => 'جدول بيانات',
])
<div {{ $attributes->merge(['class' => 'ops-table-wrap', 'tabindex' => '0', 'role' => 'region', 'aria-label' => $label]) }}>
    {{ $slot }}
</div>
