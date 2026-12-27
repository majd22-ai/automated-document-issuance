@extends('layouts.public')
@section('title', 'متابعة طلب إصدار بطاقة شخصية بدل فاقد')
@section('content')
@php
    $status = (string) ($application->status ?? 'submitted');
    $isPreAcceptance = in_array($status, ['submitted', 'under_review', 'requires_correction'], true);
    $isAcceptedOrLater = in_array($status, ['accepted', 'approved', 'processing', 'completed'], true);
    $feeDue = $isAcceptedOrLater && $application->charge?->status === 'due';
    $statusMessage = match ($status) {
        'submitted' => 'تم استلام طلبك، وهو الآن قيد المراجعة.',
        'under_review' => 'تم استلام طلبك، وهو الآن قيد المراجعة من قِبل الموظف المختص.',
        'requires_correction' => 'يرجى استكمال الملاحظات المطلوبة لإعادة تقديم الطلب.',
        'accepted', 'approved' => $feeDue
            ? 'تم قبول طلبك، يرجى استكمال سداد رسوم الخدمة لإصدار البطاقة.'
            : 'تم قبول طلبك وجارٍ استكمال إجراءات إصدار البطاقة.',
        'processing' => 'جارٍ تجهيز بطاقة بدل الفاقد الخاصة بك.',
        'completed' => 'تم إصدار بطاقة بدل الفاقد بنجاح.',
        'rejected' => 'تم رفض طلبك. راجع سبب الرفض الموضح أدناه.',
        'cancelled' => 'تم إلغاء هذا الطلب.',
        default => 'تم استلام طلبك، وهو الآن قيد المراجعة.',
    };
@endphp
<section class="section" dir="rtl">
    <div class="container">
        <div class="card" style="padding:1.75rem;max-width:48rem;margin-inline:auto;">
            <h1 style="margin-top:0;">إصدار بطاقة شخصية بدل فاقد</h1>

            <div class="alert {{ $status === 'rejected' ? 'alert-danger' : ($status === 'completed' ? 'alert-success' : 'alert-info') }}" role="status" style="margin-block:1rem 1.5rem;">
                {{ $statusMessage }}
            </div>

            <dl style="display:grid;grid-template-columns:minmax(140px,auto) 1fr;gap:.65rem 1.25rem;margin-block:1rem 1.5rem;">
                <dt><strong>رقم الطلب المرجعي</strong></dt>
                <dd style="margin:0;"><bdi dir="ltr">{{ $application->reference }}</bdi></dd>

                <dt><strong>اسم الخدمة</strong></dt>
                <dd style="margin:0;">إصدار بطاقة شخصية بدل فاقد</dd>

                <dt><strong>تاريخ تقديم الطلب</strong></dt>
                <dd style="margin:0;"><bdi dir="ltr">{{ $application->submitted_at?->format('Y-m-d H:i') ?? $application->created_at?->format('Y-m-d H:i') ?? '—' }}</bdi></dd>

                <dt><strong>حالة الطلب الحالية</strong></dt>
                <dd style="margin:0;"><strong>{{ $application->statusLabel() }}</strong></dd>

                @if(filled($application->citizen_visible_reason))
                    <dt><strong>{{ $status === 'rejected' ? 'سبب الرفض' : 'ملاحظات موجهة إليك' }}</strong></dt>
                    <dd style="margin:0;">{{ $application->citizen_visible_reason }}</dd>
                @endif
            </dl>

            @if($isAcceptedOrLater && $appointment?->slot)
                <section style="background:#f8fafc;border:1px solid #cbd5e1;border-radius:8px;padding:1rem 1.25rem;margin-block:1rem 1.5rem;">
                    <h2 style="margin-top:0;font-size:1.05rem;">موعد الحضور والاستلام</h2>
                    <dl style="display:grid;grid-template-columns:minmax(130px,auto) 1fr;gap:.5rem 1rem;margin:0;">
                        <dt><strong>التاريخ والوقت</strong></dt>
                        <dd style="margin:0;"><bdi dir="ltr">{{ $appointment->slot->starts_at->setTimezone(config('operations.timezone'))->format('Y-m-d H:i') }}</bdi></dd>

                        <dt><strong>المركز</strong></dt>
                        <dd style="margin:0;">{{ $appointment->slot->center }}</dd>
                    </dl>
                    <p style="margin:.75rem 0 0;font-size:.92rem;line-height:1.7;">أحضر الرقم المرجعي للطلب ووثيقة إثبات الهوية المتاحة عند المراجعة.</p>
                </section>
            @endif

            <div style="display:flex;gap:.75rem;flex-wrap:wrap;align-items:center;margin-top:1.25rem;">
                @if($feeDue)
                    <button type="button" class="btn btn-primary" data-open-payment-modal="{{ $application->id }}">سداد رسوم الخدمة</button>
                @endif

                @if($application->issuedDocument && $application->issuedDocument->status === 'active')
                    <a class="btn btn-primary" href="{{ route('citizen.documents.show', $application->issuedDocument) }}">عرض الوثيقة الإلكترونية</a>
                @endif

                <a class="btn btn-outline" href="{{ route($returnRoute, $returnFilters) }}">العودة إلى طلباتي</a>
            </div>
        </div>
    </div>
</section>
@endsection
