@php
  $locationQuery = 'مجمع الإصدار الآلي الموحد، شارع خولان، صنعاء، اليمن';
  $mapQuery = rawurlencode($locationQuery);
@endphp
<section class="gov-location-section section" id="location" aria-labelledby="location-heading">
  <div class="gov-container">
    <div class="gov-location-heading">
      <h2 id="location-heading">موقعنا</h2>
      <p>مجمع الإصدار الآلي الموحد — شارع خولان، صنعاء</p>
    </div>
    <div class="gov-location-card" role="region" aria-label="موقع مجمع الإصدار الآلي الموحد">
      <div class="gov-location-pin" aria-hidden="true">
        <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s7-6.2 7-12a7 7 0 1 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="10" r="2.6"/></svg>
      </div>
      <div class="gov-location-meta">
        <strong>المقر الرئيسي — مجمع الإصدار الآلي الموحد</strong>
        <p>{{ $locationQuery }}</p>
        <small>ساعات الاستقبال في المكاتب التجريبية: من الأحد إلى الخميس، 08:00 صباحًا – 02:00 ظهرًا</small>
      </div>
      <a class="gov-location-directions btn btn-outline" href="https://www.google.com/maps/dir/?api=1&amp;destination={{ $mapQuery }}" target="_blank" rel="noopener noreferrer">
        <x-icon name="location" /> فتح الموقع والاتجاهات في خرائط Google <x-icon name="arrow-left" />
      </a>
    </div>
  </div>
</section>
