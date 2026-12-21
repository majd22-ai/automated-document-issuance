@extends('layouts.public')
@section('title', 'الخدمات الإلكترونية - منصة الإصدار الآلي للوثائق')
@section('content')
<section class="section gov-catalog-page" data-catalog-root>
  <div class="gov-container">
    <div class="section-header">
      <h1>الخدمات الإلكترونية</h1>
      <p>اختر القطاع أو ابحث مباشرةً عن الخدمة المطلوبة لتعبئة النموذج وإرفاق المستندات ومتابعة الطلب إلكترونيًا.</p>
    </div>

    <div class="gov-catalog-controls" role="region" aria-label="البحث وتصفية الخدمات الإلكترونية">
      <div class="gov-catalog-search-row">
        <div class="gov-catalog-search-box">
          <label for="catalog-search-input" class="gov-catalog-search-label">ابحث عن خدمة بالاسم أو القطاع</label>
          <div class="gov-catalog-search-field">
            <span class="gov-catalog-search-icon" aria-hidden="true"><x-icon name="search" /></span>
            <input
              id="catalog-search-input"
              type="search"
              class="form-control gov-catalog-input"
              placeholder="مثال: بطاقة شخصية، جواز سفر، شهادة ميلاد، رخصة قيادة..."
              autocomplete="off"
              data-catalog-search
            >
          </div>
        </div>
        <div class="gov-catalog-quick-links">
          <a class="btn btn-outline gov-catalog-util-btn" href="{{ route('public.verify') }}">التحقق من الوثائق</a>
          <a class="btn btn-outline gov-catalog-util-btn" href="{{ route('inquiries.index') }}">الاستعلامات</a>
          @auth
            @if(auth()->user()->role === 'citizen')
              <a class="btn btn-primary" href="{{ route('citizen.dashboard') }}">لوحة تحكم المواطن</a>
            @endif
          @endauth
        </div>
      </div>

      <div class="gov-catalog-pills" role="group" aria-label="تصفية حسب القطاع">
        <button type="button" class="gov-catalog-pill is-active" data-catalog-sector="all" aria-pressed="true">جميع القطاعات</button>
        @foreach($sectors as $sector)
          <button type="button" class="gov-catalog-pill" data-catalog-sector="{{ $sector['key'] }}" aria-pressed="false">
            {{ $sector['title'] }}
          </button>
        @endforeach
      </div>
      <p class="gov-catalog-count" data-catalog-count role="status" aria-live="polite"></p>
    </div>

    <div class="gov-catalog-empty" data-catalog-empty hidden role="status">
      <p>لا توجد خدمات مطابقة لبحثك الحالي.</p>
      <button type="button" class="btn btn-outline gov-catalog-util-btn" data-catalog-reset>إعادة عرض جميع الخدمات</button>
    </div>

    @foreach($sectors as $sector)
      <section class="gov-catalog-sector" id="sector-{{ $sector['key'] }}" data-catalog-section="{{ $sector['key'] }}" aria-labelledby="sector-heading-{{ $sector['key'] }}">
        <header class="gov-catalog-sector__head">
          <div class="gov-catalog-sector__title-wrap">
            <span class="gov-catalog-sector__icon" aria-hidden="true"><x-icon name="{{ $sector['icon'] }}" /></span>
            <div>
              <h2 id="sector-heading-{{ $sector['key'] }}">{{ $sector['title'] }}</h2>
              <p class="gov-catalog-sector__desc">{{ $sector['description'] }}</p>
            </div>
          </div>
        </header>

        @if(!empty($sector['codes']))
          <div class="gov-catalog-grid">
            @foreach($sector['codes'] as $code)
              @php($svc = $services[$code] ?? null)
              @if($svc)
                <x-service-catalog-card
                  :service="$svc"
                  :sector-key="$sector['key']"
                  :sector-title="$sector['title']"
                  :icon="$sector['icon']"
                />
              @endif
            @endforeach
          </div>
        @endif

        @if(!empty($sector['tools']))
          <div class="gov-catalog-tools">
            @foreach($sector['tools'] as $tool)
              <a class="btn btn-outline gov-catalog-util-btn" href="{{ $tool['route'] }}">{{ $tool['label'] }}</a>
            @endforeach
          </div>
        @endif
      </section>
    @endforeach
  </div>
</section>
@endsection

@push('scripts')
<script src="{{ asset('js/service-catalog-filter.js') }}?v={{ filemtime(public_path('js/service-catalog-filter.js')) }}" defer></script>
@endpush
