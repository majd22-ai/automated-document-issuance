@if(\App\Services\Identity\IdentityJourney::applies($application))
@php($identityInvoice = $application->charge()->with('postalCollection')->first())
<section class="card" style="padding:1.5rem;margin-block:1rem"><h2>رسوم وموعد الهوية</h2>
@if($identityInvoice)<p>الفاتورة <bdi>{{ $identityInvoice->invoice_number }}</bdi> — {{ $identityInvoice->amount }} {{ $identityInvoice->currency }} — {{ $identityInvoice->statusLabel() }}</p>
@if($identityInvoice->postalCollection)<p>سند البريد <bdi>{{ $identityInvoice->postalCollection->receipt_reference }}</bdi></p>
@elseif($identityInvoice->status==='due')
    <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:center;margin-block:.75rem">
        @if($application->service_code !== 'identity-first-issue')
            <button type="button" class="btn btn-primary" data-open-payment-modal="{{ $application->id }}">تفاصيل الدفع والمحفظة</button>
        @endif
        @if(auth()->user()->role === 'citizen' && in_array($application->service_code, ['identity-first-issue', 'identity-renewal'], true) && \App\Services\Postal\PostalCollections::citizenSimulationEnabled())
            <a class="btn btn-outline" href="{{ route('citizen.demo-postal.show', ['invoice' => $identityInvoice->invoice_number]) }}"
               data-ops-open="citizen-postal" data-ops-postal-invoice="{{ $identityInvoice->invoice_number }}"
               aria-controls="operations-tools">الدفع في مكتب البريد التجريبي</a>
        @endif
    </div>
@endif
@else<p>تصدر الفاتورة عند القبول المبدئي للطلب.</p>@endif
@if(auth()->user()->role !== 'citizen' || app(\App\Services\Identity\IdentityJourney::class)->paid($application))
    @foreach($application->appointments()->with('slot')->whereIn('status',['booked','confirmed'])->get() as $identityVisit)
        <p>موعد {{ $application->service_code === 'identity-renewal' ? 'الاستلام' : 'الحضور' }}: {{ $identityVisit->slot?->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i') }} — {{ $identityVisit->slot?->center }}. @if($application->service_code === 'identity-first-issue') أحضر أصول الوثائق لاستكمال إجراءات البطاقة.@endif</p>
    @endforeach
@endif
@if(auth()->user()->role==='citizen' && $application->status==='requires_correction')<a class="btn btn-primary" href="{{ route('citizen.identity-card.show',$application->identityCardForm) }}">استكمال استمارة الهوية وإعادة التقديم</a>@endif
@can('viewReview',$application)<a class="btn btn-outline" href="{{ route('employee.applications.review',$application->id) }}">ملف معاملة الهوية</a>@endcan
</section>
@endif
