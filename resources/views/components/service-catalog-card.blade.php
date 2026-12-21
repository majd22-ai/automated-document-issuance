@props([
    'service',
    'sectorKey' => '',
    'sectorTitle' => '',
    'icon' => 'file',
])
@php
    $currencyLabel = in_array(strtoupper((string) ($service->currency ?? '')), ['YER', 'RYR', ''], true)
        ? 'ريال يمني'
        : $service->currency;
    $feeLabel = $service->fee
        ? number_format((float) $service->fee, 0).' '.$currencyLabel
        : 'خدمة إلكترونية';
@endphp
<article
    class="gov-catalog-card"
    data-catalog-card
    data-sector="{{ $sectorKey }}"
    data-search-text="{{ mb_strtolower($service->name.' '.$service->description.' '.$sectorTitle.' '.$service->code) }}"
>
    <div class="gov-catalog-card__body">
        <div class="gov-catalog-card__icon" aria-hidden="true">
            <x-icon :name="$icon" />
        </div>
        <div class="gov-catalog-card__content">
            <h3 class="gov-catalog-card__title">{{ $service->name }}</h3>
            @if(filled($service->description))
                <p class="gov-catalog-card__desc">{{ $service->description }}</p>
            @endif
        </div>
    </div>
    <div class="gov-catalog-card__footer">
        <span class="gov-catalog-card__fee">{{ $feeLabel }}</span>
        <a class="gov-catalog-card__cta" href="{{ route('services.catalog.show', $service->code) }}">
            <span>تقديم / عرض</span>
            <x-icon name="arrow-left" />
        </a>
    </div>
</article>
