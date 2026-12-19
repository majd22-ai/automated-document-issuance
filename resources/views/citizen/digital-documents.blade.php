@extends('layouts.public')
@section('title', 'الوثائق الرقمية - حسابي')
@section('content')
<x-workspace-dashboard dashboard-role="citizen">
  <x-workspace-heading title="محفظة الوثائق الرقمية" role-label="مساحة المواطن" description="بطاقات رقمية تجريبية للوثائق المسجلة مع رمز تحقق QR لكل وثيقة (محاكاة تعليمية مستقلة)." />

  <article class="card ops-card">
    <h2>بطاقة الهوية الوطنية الرقمية (تجريبية)</h2>
    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:1.25rem;">
      <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:.75rem;flex:1 1 320px;margin:0;">
        <div><dt>الاسم الكامل</dt><dd>{{ $citizen->name }}</dd></div>
        <div><dt>الرقم الوطني</dt><dd dir="ltr">{{ $citizen->nationalIdentity() ?? 'غير مسجل' }}</dd></div>
        @if($citizen->residency_number)
          <div><dt>رقم الإقامة (تجريبي)</dt><dd dir="ltr">{{ $citizen->residency_number }}</dd></div>
        @endif
        <div><dt>الجنسية</dt><dd>{{ $citizen->nationality ?? 'يمني' }}</dd></div>
        <div><dt>العنوان الوطني</dt><dd>{{ $citizen->national_address ?? 'غير مسجل' }}</dd></div>
        <div><dt>حالة الحساب</dt><dd>{{ $citizen->accountStatusLabel() }}</dd></div>
      </dl>
      <div style="text-align:center;padding:.75rem;border:1px solid var(--border-light);border-radius:8px;background:#fff;">
        <img src="{{ $accountQr }}" alt="رمز التحقق للهوية الرقمية" width="110" height="110">
        <div style="font-size:.75rem;color:var(--text-secondary);margin-top:.35rem;">رمز التحقق الرقمي</div>
      </div>
    </div>
  </article>

  <div class="ops-grid">
    @forelse($documents as $doc)
      <article class="card ops-card" style="display:flex;flex-direction:column;justify-content:space-between;gap:1rem;">
        <div>
          <span class="ops-status">{{ $doc->validityLabel() }}</span>
          <h2 style="margin:.6rem 0 .4rem;">{{ $doc->document_type }}</h2>
          <p class="ops-help" style="margin:0 0 .5rem;">رقم الوثيقة: <strong dir="ltr">{{ $doc->document_number }}</strong></p>
          <p class="ops-help" style="margin:0;">تاريخ الإصدار: {{ $doc->issued_at?->format('Y-m-d') ?? '-' }}</p>
          <p class="ops-help" style="margin:0;">تاريخ الانتهاء: {{ $doc->expires_at?->format('Y-m-d') ?? 'غير محدد' }}</p>
        </div>
        <div style="display:flex;align-items:center;justify-content:space-between;gap:.75rem;padding-top:.75rem;border-top:1px solid var(--border-light);">
          <img src="{{ $doc->qr_data_uri }}" alt="رمز QR للوثيقة {{ $doc->document_number }}" width="86" height="86">
          <div style="display:flex;flex-direction:column;gap:.4rem;">
            @if(in_array($doc->application?->service_code, ['identity-renewal', 'identity-lost'], true) && $doc->issued_by && $doc->status === 'active')
              <a class="btn btn-primary" href="{{ route('citizen.documents.electronic-card', $doc->id) }}">عرض البطاقة الإلكترونية</a>
            @endif
            <a class="btn btn-primary" href="{{ route('citizen.documents.show', $doc->id) }}">عرض التفاصيل</a>
            @if($doc->issued_by && auth()->user()->can('view', $doc))
              <a class="btn btn-outline" href="{{ route('citizen.documents.preview', $doc->id) }}" target="_blank" rel="noopener">معاينة PDF</a>
            @endif
            @if($doc->issued_by && auth()->user()->can('download', $doc))
              <a class="btn btn-outline" href="{{ route('citizen.documents.download', $doc->id) }}">تنزيل PDF</a>
            @endif
            <a class="btn btn-outline" href="{{ route('public.verify', ['code' => $doc->document_number]) }}">التحقق الإلكتروني</a>
          </div>
        </div>
      </article>
    @empty
      <article class="card ops-card">
        <h2>لا توجد وثائق صادرة بعد</h2>
        <p class="ops-empty">عند إصدار بطاقة شخصية أو جواز سفر أو رخصة قيادة أو استمارة مركبة ستظهر هنا كبطاقة رقمية مع رمز QR.</p>
      </article>
    @endforelse
  </div>
</x-workspace-dashboard>
@endsection
