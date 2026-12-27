@extends('layouts.public')
@section('title','متابعة مراحل الطلب')
@section('content')
@include('components.identity-journey-summary')
<section class="section"><div class="container"><h1>متابعة مراحل الطلب</h1>
<x-request-progress :application="$application" :is-staff="auth()->user()->role !== 'citizen'" />
<div class="card" style="padding:1.5rem">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1rem;">
        <div>
            <p style="margin:0"><strong>المرحلة الحالية: {{ $application->statusLabel() }}</strong></p>
            <p style="margin:.3rem 0 0 0">الخطوة التالية: {{ $nextAction }}</p>
        </div>
        @if($application->service_code === 'identity-renewal' && $application->issuedDocument && $application->issuedDocument->issued_by && $application->issuedDocument->status === 'active')
            @php($cardRoute = auth()->user()->role === 'citizen' ? 'citizen.documents.electronic-card' : 'employee.documents.electronic-card')
            <a class="btn btn-primary" href="{{ route($cardRoute, $application->issuedDocument) }}">{{ auth()->user()->role === 'citizen' ? 'عرض البطاقة الإلكترونية' : 'عرض وطباعة البطاقة الإلكترونية' }}</a>
        @endif
        @if(auth()->user()->role === 'citizen' && ($application->service_code !== 'identity-lost' || (in_array($application->status, ['accepted', 'approved'], true) && $application->charge?->status === 'due')))
            <button type="button" class="btn btn-primary" data-open-payment-modal="{{ $application->id }}">تفاصيل الدفع والمحفظة</button>
        @endif
    </div>
    @if($lastDecision)<p>آخر قرار: {{ \App\Services\Tracking\ApplicationTimeline::LABELS[$lastDecision->action]??'تحديث الطلب' }} — {{ $lastDecision->decided_at->format('Y-m-d H:i') }}</p>@if($lastDecision->public_reason)<p>{{ $lastDecision->public_reason }}</p>@endif @endif @include('components.request-details')</div>
<section class="card" style="padding:1.5rem;margin-block:1rem"><h2>الخط الزمني</h2><p>تواريخ فعلية من السجلات. المراحل التي لم تحدث ليس لها تواريخ مفترضة.</p><ol>@forelse($timeline as $entry)<li style="margin-block:1rem"><h3>{{ \App\Services\Tracking\ApplicationTimeline::LABELS[$entry->action]??'تحديث الطلب' }}</h3><time>{{ $entry->occurred_at }}</time>@if($entry->public_reason)<p>{{ $entry->public_reason }}</p>@endif @if($entry->action==='delivery_status')<p>{{ \App\Models\DocumentDelivery::LABELS[$entry->to_status]??'تحديث مسجل للتسليم' }}</p>@endif</li>@empty<li>لا توجد مراحل مؤرخة مسجلة لهذا الطلب التاريخي.</li>@endforelse</ol>{{ $timeline->links() }}</section><a href="{{ route($returnRoute, $returnFilters) }}">{{ $returnRoute === 'employee.dashboard' ? 'العودة إلى لوحة الموظف' : 'العودة إلى قائمة الطلبات' }}</a></div></section>
@endsection
