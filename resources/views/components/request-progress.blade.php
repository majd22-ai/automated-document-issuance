@props(['application', 'isStaff' => false])
@php
    $timelineService = app(\App\Services\Tracking\ApplicationTimeline::class);
    $summary = $timelineService->summary($application);
    $steps = $timelineService->progress($application);
@endphp
<div class="req-progress-card" dir="rtl" aria-label="تقدم مراحل الطلب">
    <div class="req-progress-header">
        <div>
            <span class="req-progress-kicker">حالة تقدم المعاملة</span>
            <h2 class="req-progress-title">
                <span class="req-badge req-badge--{{ $summary['tone'] }}">{{ $summary['label'] }}</span>
            </h2>
        </div>
        <div class="req-progress-meta">
            <span>الرسوم: <strong>{{ $summary['fee_status_label'] }}@if($summary['fee_amount']) ({{ $summary['fee_amount'] }})@endif</strong></span>
            <span>المرفقات والصور: <strong>{{ $summary['needs_attachment'] ? 'مطلوب إعادة رفع / استبدال' : ($application->attachments->isNotEmpty() ? 'مرفوعة' : 'لا توجد مرفقات') }}</strong></span>
            @if($summary['issued_label'])
                <span>الوثيقة: <strong>{{ $summary['issued_label'] }}@if($summary['delivery_label']) — {{ $summary['delivery_label'] }}@endif</strong></span>
            @endif
        </div>
    </div>

    <ol class="req-stepper">
        @foreach($steps as $index => $step)
            <li class="req-step req-step--{{ $step['state'] }}">
                <span class="req-step-dot" aria-hidden="true">
                    @if($step['state'] === 'done')✓@elseif($step['state'] === 'warning')!@elseif($step['state'] === 'danger')×@else{{ $index + 1 }}@endif
                </span>
                <span class="req-step-label">{{ $step['label'] }}</span>
            </li>
        @endforeach
    </ol>

    @if($summary['fee_due'])
        <div class="alert alert-warning req-action-alert" role="status">
            <div>
                <strong>{{ $isStaff ? 'بانتظار سداد الرسوم من المواطن:' : 'مطلوب دفع الرسوم:' }}</strong>
                <span>المبلغ المستحق {{ $summary['fee_amount'] }} ({{ $summary['fee_status_label'] }}).</span>
            </div>
            @if(!$isStaff)
                <button type="button" class="btn btn-primary" data-open-payment-modal="{{ $application->id }}">سداد الرسوم الآن</button>
            @endif
        </div>
    @endif

    @if($summary['needs_attachment'] || $application->status === 'requires_correction')
        <div class="alert alert-warning req-action-alert" role="status">
            <div>
                <strong>{{ $isStaff ? 'بانتظار استكمال المواطن:' : 'مطلوب إجراء منك:' }}</strong>
                <span>
                    @if($summary['needs_attachment'])
                        إعادة رفع الصورة أو المرفق ({{ implode('، ', $summary['rejected_attachments']) }}).
                    @else
                        استكمال البيانات أو المرفقات المطلوبة وإعادة إرسال الطلب.
                    @endif
                </span>
            </div>
            @if(!$isStaff)
                <a class="btn btn-primary" href="{{ route('citizen.applications.correction', $application->id) }}">استكمال البيانات والمرفقات</a>
            @endif
        </div>
    @endif
</div>
