@extends('layouts.public')

@section('title', $sectorTitle . ' - البوابة الوطنية الموحدة')

@section('content')
  <div class="nat-page">
    <section class="nat-hero" aria-labelledby="sector-hero-title">
      <div class="nat-container">
        <div class="nat-hero-grid">
          <div class="nat-hero-copy">
            <a href="{{ route('home') }}" class="gw-back-link">
              <span>← العودة لاختيار البوابة (أفراد / أعمال / حكومات)</span>
            </a>

            <div class="nat-emblems">
              <div class="nat-emblems-logos">
                <img src="{{ asset('assets/images/banner/yemen-eagle.webp') }}" alt="شعار الجمهورية">
                <img src="{{ asset('assets/images/banner/moi-logo.webp') }}" alt="شعار وزارة الداخلية">
                <img src="{{ asset('assets/images/logos/platform-logo-transparent.png') }}" alt="شعار المنصة الوطنية">
              </div>
              <div class="nat-emblems-text">
                <strong>{{ $sectorBadge }}</strong>
                <span>الجمهورية اليمنية — المنصة الوطنية الموحدة</span>
              </div>
            </div>

            <h1 id="sector-hero-title" class="nat-hero-title">
              {{ $sectorHeading }} <span>{{ $sectorHighlight }}</span>
            </h1>

            <p class="nat-hero-desc">{{ $sectorDescription }}</p>

            <div class="nat-hero-actions">
              <a href="{{ route('login') }}" class="nat-btn-gold">
                <x-icon name="user" />
                <span>{{ $primaryCta }}</span>
              </a>
              <a href="{{ route('public.verify') }}" class="nat-btn-glass">
                <x-icon name="search" />
                <span>التحقق الإلكتروني من الوثائق</span>
              </a>
              <a href="{{ route('landing') }}" class="nat-btn-glass">
                <x-icon name="home" />
                <span>استعراض بوابة الأفراد الوطنية</span>
              </a>
            </div>
          </div>

          <div class="nat-hero-visual">
            <div class="nat-hero-image-wrap">
              <img src="{{ asset('assets/images/banner/unified-issuance-building.webp') }}" alt="{{ $sectorTitle }}">
            </div>
            <div class="nat-hero-caption">
              <div>
                <strong>{{ $visualTitle }}</strong>
                <span>{{ $visualSubtitle }}</span>
              </div>
              <x-icon name="{{ $sectorIcon }}" />
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="nat-section">
      <div class="nat-container">
        <div class="nat-section-header">
          <span class="nat-eyebrow">{{ $pillarsEyebrow }}</span>
          <h2>{{ $pillarsHeading }}</h2>
          <p>{{ $pillarsSubheading }}</p>
        </div>

        <div class="nat-sectors-grid">
          @foreach($features as $feature)
            <article class="nat-sector-card">
              <div class="nat-sector-icon"><x-icon name="{{ $feature['icon'] }}" /></div>
              <div class="nat-sector-body">
                <h3>{{ $feature['title'] }}</h3>
                <p>{{ $feature['body'] }}</p>
              </div>
            </article>
          @endforeach
        </div>
      </div>
    </section>
  </div>
@endsection
