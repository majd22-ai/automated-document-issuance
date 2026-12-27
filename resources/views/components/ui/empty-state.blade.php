@props([
    'title' => 'لا توجد بيانات حاليًا',
    'description' => null,
    'icon' => null,
])
<div {{ $attributes->merge(['class' => 'ops-empty', 'role' => 'status']) }}>
    @if($icon)
        <div aria-hidden="true" style="margin-bottom:.5rem;"><x-icon :name="$icon" size="32" /></div>
    @endif
    <p style="font-weight:700;margin:0 0 .35rem;">{{ $title }}</p>
    @if($description)
        <p style="margin:0 0 .85rem;color:var(--text-secondary,#60666d);">{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
