@extends('layouts.public')

@section('title', 'البوابة الوطنية الموحدة - اختيار القطاع')

@section('content')
  <section class="gw-stage" aria-labelledby="gw-main-title">
    <div class="gw-inner">
      <div class="gw-crest-bar">
        <img src="{{ asset('assets/images/banner/yemen-eagle.webp') }}" alt="شعار الجمهورية">
        <img src="{{ asset('assets/images/banner/moi-logo.webp') }}" alt="شعار وزارة الداخلية">
        <img src="{{ asset('assets/images/logos/platform-logo-transparent.png') }}" alt="شعار المنصة الوطنية">
        <span>الجمهورية اليمنية — البوابة الوطنية للإصدار الآلي للوثائق</span>
      </div>

      <h1 id="gw-main-title" class="gw-title">مرحباً بكم في البوابة الوطنية الموحدة</h1>
      <p class="gw-subtitle">
        المنظومة السيادية للتحول الرقمي وإصدار الوثائق الرسمية. اختر البوابة المخصصة لفئتك للانتقال إلى صفحة التعريف الوطنية والخدمات المرتبطة بها.
      </p>

      <div class="gw-cards">
        {{-- Individuals --}}
        <a href="{{ route('landing') }}" class="gw-card">
          <div>
            <div class="gw-card-top">
              <div class="gw-card-icon"><x-icon name="user" /></div>
              <span class="gw-card-tag">بوابة المواطنين</span>
            </div>
            <h2>أفراد</h2>
            <p>
              البوابة الوطنية المخصصة للمواطنين والمقيمين لإصدار وتجديد الوثائق الرسمية، متابعة المعاملات، وحجز المواعيد إلكترونيًا بأعلى معايير الأمان.
            </p>
          </div>
          <span class="gw-card-cta">
            <span>الدخول إلى بوابة الأفراد</span>
            <x-icon name="arrow-left" />
          </span>
        </a>

        {{-- Business --}}
        <a href="{{ route('sector.business') }}" class="gw-card gw-card--gold">
          <div>
            <div class="gw-card-top">
              <div class="gw-card-icon"><x-icon name="briefcase" /></div>
              <span class="gw-card-tag">المنشآت والشركات</span>
            </div>
            <h2>أعمال</h2>
            <p>
              البوابة المؤسسية المخصصة لقطاع الأعمال والشركات للتحقق الرقمي من الوثائق الرسمية، وإدارة التصاريح والربط الآمن مع الجهات المختصة.
            </p>
          </div>
          <span class="gw-card-cta">
            <span>الدخول إلى بوابة الأعمال</span>
            <x-icon name="arrow-left" />
          </span>
        </a>

        {{-- Government --}}
        <a href="{{ route('sector.government') }}" class="gw-card gw-card--navy">
          <div>
            <div class="gw-card-top">
              <div class="gw-card-icon"><x-icon name="shield" /></div>
              <span class="gw-card-tag">الجهات الحكومية</span>
            </div>
            <h2>حكومات</h2>
            <p>
              بوابة التكامل السيادي والاعتماد المؤسسي المخصصة للوزارات والهيئات الحكومية وموظفي التدقيق والربط البيني بين السجلات الوطنية.
            </p>
          </div>
          <span class="gw-card-cta">
            <span>الدخول إلى بوابة الحكومات</span>
            <x-icon name="arrow-left" />
          </span>
        </a>
      </div>
    </div>
  </section>
@endsection
