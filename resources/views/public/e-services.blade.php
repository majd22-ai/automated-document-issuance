@extends('layouts.public')
@section('title', 'الخدمات الإلكترونية - منصة الإصدار الآلي للوثائق')
@section('content')
<section class="section">
  <div class="gov-container">
    <div class="section-header">
      <h1>الخدمات الإلكترونية</h1>
      <p>اختر القطاع والخدمة المطلوبة لتعبئة النموذج وإرفاق المستندات ومتابعة الطلب إلكترونيًا (محاكاة تعليمية مستقلة).</p>
    </div>

    <div class="ops-toolbar" style="justify-content:center;margin-bottom:2rem;">
      <a class="btn btn-primary" href="{{ route('inquiries.index') }}">الانتقال إلى قسم الاستعلامات</a>
      @auth
        @if(auth()->user()->role === 'citizen')
          <a class="btn btn-outline" href="{{ route('citizen.dashboard') }}">لوحة تحكم المواطن</a>
        @endif
      @endauth
    </div>

    @foreach($sectors as $sector)
      <article class="card ops-card" id="sector-{{ $sector['key'] }}" style="padding:1.5rem;margin-bottom:1.5rem;">
        <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.6rem;">
          <x-icon name="{{ $sector['icon'] }}" />
          <h2 style="margin:0;">{{ $sector['title'] }}</h2>
        </div>
        <p class="ops-help" style="margin-bottom:1rem;">{{ $sector['description'] }}</p>

        @if(!empty($sector['codes']))
          <div class="ops-grid">
            @foreach($sector['codes'] as $code)
              @php
                $svc = $services[$code] ?? null;
              @endphp
              @if($svc)
                <div class="card" style="padding:1rem;border:1px solid var(--border-light);display:flex;flex-direction:column;justify-content:space-between;gap:.65rem;">
                  <div>
                    <h3 style="margin:0 0 .35rem;font-size:1rem;">{{ $svc->name }}</h3>
                    <p class="ops-help" style="margin:0;font-size:.86rem;">{{ $svc->description }}</p>
                  </div>
                  @php
                    $currencyLabel = in_array(strtoupper((string) ($svc->currency ?? '')), ['YER', 'RYR', ''], true) ? 'ريال يمني' : $svc->currency;
                  @endphp
                  <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem;padding-top:.5rem;border-top:1px solid var(--border-light);">
                    <span class="ops-status">{{ $svc->fee ? number_format((float) $svc->fee, 0) . ' ' . $currencyLabel : 'خدمة إلكترونية' }}</span>
                    <a class="btn btn-primary" href="{{ route('services.catalog.show', $svc->code) }}">تقديم / عرض</a>
                  </div>
                </div>
              @endif
            @endforeach
          </div>
        @endif

        @if(!empty($sector['tools']))
          <div class="ops-toolbar" style="margin-top:1rem;">
            @foreach($sector['tools'] as $tool)
              <a class="btn btn-outline" href="{{ $tool['route'] }}">{{ $tool['label'] }}</a>
            @endforeach
          </div>
        @endif
      </article>
    @endforeach
  </div>
</section>
@endsection
