@php
  $isCitizen = auth()->check() && auth()->user()->role === 'citizen';
  $categories = [
    [
      'title' => 'خدماتي',
      'icon' => 'briefcase',
      'href' => $isCitizen ? route('citizen.applications.index') : route('services.index'),
      'keywords' => 'خدماتي طلباتي الخدمات الإلكترونية المعاملات جميع الخدمات',
    ],
    [
      'title' => 'الأحوال المدنية',
      'icon' => 'identity',
      'href' => route('services.identity'),
      'keywords' => 'الأحوال المدنية البطاقة الشخصية الهوية شهادة الميلاد تجديد بدل فاقد',
    ],
    [
      'title' => 'الجوازات',
      'icon' => 'passport',
      'href' => route('services.passports'),
      'keywords' => 'الجوازات جواز السفر إصدار تجديد',
    ],
    [
      'title' => 'المرور والمركبات',
      'icon' => 'car',
      'href' => route('services.driving-licenses'),
      'keywords' => 'المرور المركبات رخصة القيادة إصدار تجديد',
    ],
    [
      'title' => 'الأمن العام',
      'icon' => 'shield',
      'href' => route('services.public-security'),
      'keywords' => 'الأمن العام خلو سوابق رخصة سلاح سلاح هوائي إفادة أمنية',
    ],
    [
      'title' => 'مواعيد',
      'icon' => 'calendar',
      'href' => $isCitizen ? route('citizen.appointments.index') : route('appointments.book'),
      'keywords' => 'مواعيد حجز موعد الحضور المراكز',
    ],
  ];

  $allServices = [
    [
      'title' => 'إصدار بطاقة شخصية لأول مرة',
      'subtitle' => 'الأحوال المدنية',
      'icon' => 'identity',
      'href' => route('services.identity.show', 'first-issue'),
      'is_new' => false,
      'keywords' => 'إصدار بطاقة شخصية لأول مرة الهوية الوطنية الأحوال المدنية',
    ],
    [
      'title' => 'تجديد بطاقة شخصية',
      'subtitle' => 'الأحوال المدنية',
      'icon' => 'identity',
      'href' => route('services.identity.show', 'renewal'),
      'is_new' => false,
      'keywords' => 'تجديد بطاقة شخصية الهوية الأحوال المدنية',
    ],
    [
      'title' => 'بدل فاقد / فقدت بطاقتي',
      'subtitle' => 'الأحوال المدنية',
      'icon' => 'identity',
      'href' => \App\Services\LostCardWorkflow::enabled() ? route('citizen.lost-cards.index') : route('services.identity.show', 'lost-replacement'),
      'is_new' => false,
      'keywords' => 'بدل فاقد فقدت بطاقتي بلاغ فقدان بطاقة الهوية',
    ],
    [
      'title' => 'إصدار شهادة ميلاد',
      'subtitle' => 'الأحوال المدنية',
      'icon' => 'file',
      'href' => route('services.catalog.show', 'birth-certificate-first-issue'),
      'is_new' => false,
      'keywords' => 'إصدار شهادة ميلاد المواليد السجل المدني',
    ],
    [
      'title' => 'إصدار شهادة وفاة',
      'subtitle' => 'الأحوال المدنية',
      'icon' => 'file',
      'href' => route('services.catalog.show', 'death-certificate-first-issue'),
      'is_new' => true,
      'keywords' => 'إصدار شهادة وفاة الأحوال المدنية السجل المدني',
    ],
    [
      'title' => 'تصحيح بيانات السجل المدني',
      'subtitle' => 'الأحوال المدنية',
      'icon' => 'clipboard-list',
      'href' => route('services.catalog.show', 'civil-record-correction'),
      'is_new' => true,
      'keywords' => 'تصحيح قيد بيانات السجل المدني الأحوال المدنية',
    ],
    [
      'title' => 'إصدار قيد عائلي',
      'subtitle' => 'الأحوال المدنية',
      'icon' => 'identity',
      'href' => route('services.catalog.show', 'family-record-issuance'),
      'is_new' => true,
      'keywords' => 'إصدار قيد عائلي بطاقة عائلية أسرة الأحوال المدنية',
    ],
    [
      'title' => 'إصدار جواز سفر',
      'subtitle' => 'الهجرة والجوازات',
      'icon' => 'passport',
      'href' => route('services.passports.show', 'first-issue'),
      'is_new' => false,
      'keywords' => 'إصدار جواز سفر لأول مرة الجوازات',
    ],
    [
      'title' => 'تجديد جواز سفر',
      'subtitle' => 'الهجرة والجوازات',
      'icon' => 'passport',
      'href' => route('services.passports.show', 'renewal'),
      'is_new' => false,
      'keywords' => 'تجديد جواز سفر الجوازات',
    ],
    [
      'title' => 'بدل فاقد / تالف جواز سفر',
      'subtitle' => 'الهجرة والجوازات',
      'icon' => 'passport',
      'href' => route('services.catalog.show', 'passport-lost-replacement'),
      'is_new' => true,
      'keywords' => 'بدل فاقد تالف جواز سفر الهجرة والجوازات',
    ],
    [
      'title' => 'إصدار رخصة قيادة',
      'subtitle' => 'الإدارة العامة للمرور',
      'icon' => 'car',
      'href' => route('services.driving-licenses.show', 'first-issue'),
      'is_new' => false,
      'keywords' => 'إصدار رخصة قيادة لأول مرة المرور',
    ],
    [
      'title' => 'تجديد رخصة قيادة',
      'subtitle' => 'الإدارة العامة للمرور',
      'icon' => 'car',
      'href' => route('services.driving-licenses.show', 'renewal'),
      'is_new' => false,
      'keywords' => 'تجديد رخصة قيادة المرور',
    ],
    [
      'title' => 'بدل فاقد / تالف رخصة قيادة',
      'subtitle' => 'الإدارة العامة للمرور',
      'icon' => 'car',
      'href' => route('services.catalog.show', 'license-lost-replacement'),
      'is_new' => true,
      'keywords' => 'بدل فاقد تالف رخصة قيادة المرور',
    ],
    [
      'title' => 'إصدار وتجديد استمارة مركبة',
      'subtitle' => 'الإدارة العامة للمرور',
      'icon' => 'car',
      'href' => route('services.catalog.show', 'vehicle-registration-renewal'),
      'is_new' => true,
      'keywords' => 'استمارة مركبة تسيير سيارة تجديد المرور',
    ],
    [
      'title' => 'نقل ملكية مركبة',
      'subtitle' => 'الإدارة العامة للمرور',
      'icon' => 'car',
      'href' => route('services.catalog.show', 'vehicle-ownership-transfer'),
      'is_new' => true,
      'keywords' => 'نقل ملكية مركبة مبايعة سيارة المرور',
    ],
    [
      'title' => 'المخالفات وبراءة الذمة المرورية',
      'subtitle' => 'الإدارة العامة للمرور',
      'icon' => 'clipboard-list',
      'href' => route('services.catalog.show', 'traffic-violations-inquiry'),
      'is_new' => true,
      'keywords' => 'استعلام سداد مخالفات مرورية براءة ذمة المرور',
    ],
    [
      'title' => 'إصدار شهادة خلو سوابق',
      'subtitle' => 'الأمن العام',
      'icon' => 'shield',
      'href' => route('services.catalog.show', 'criminal-clearance-first-issue'),
      'is_new' => true,
      'keywords' => 'إصدار شهادة خلو سوابق الأمن العام الصحيفة الجنائية',
    ],
    [
      'title' => 'إصدار رخصة سلاح',
      'subtitle' => 'الأمن العام',
      'icon' => 'shield',
      'href' => route('services.catalog.show', 'firearm-license-first-issue'),
      'is_new' => true,
      'keywords' => 'إصدار رخصة سلاح الأمن العام ترخيص سلاح',
    ],
    [
      'title' => 'فقدان أو تلف رخصة سلاح هوائي',
      'subtitle' => 'الأمن العام',
      'icon' => 'shield',
      'href' => route('services.catalog.show', 'airgun-license-loss-damage'),
      'is_new' => true,
      'keywords' => 'الإبلاغ عن فقدان أو تلف رخصة سلاح هوائي الأمن العام',
    ],
    [
      'title' => 'طلبات الإفادة الأمنية',
      'subtitle' => 'الأمن العام',
      'icon' => 'file',
      'href' => route('services.catalog.show', 'security-statement-request'),
      'is_new' => true,
      'keywords' => 'طلب إفادة أمنية الأمن العام إفادة',
    ],
    [
      'title' => 'الاستعلام عن حالة طلب',
      'subtitle' => 'المتابعة والاستعلام',
      'icon' => 'search',
      'href' => route('inquiry.reference'),
      'is_new' => false,
      'keywords' => 'الاستعلام عن حالة طلب الرقم المرجعي المتابعة',
    ],
    [
      'title' => 'إرشادات السجل المدني',
      'subtitle' => 'المتطلبات والوثائق',
      'icon' => 'clipboard-list',
      'href' => route('services.civil-registry.guide', 'identity'),
      'is_new' => false,
      'keywords' => 'إرشادات السجل المدني متطلبات الهوية الميلاد الوفاة',
    ],
    [
      'title' => 'تواصل معنا والبلاغات',
      'subtitle' => 'الدعم والشكاوى',
      'icon' => 'phone',
      'href' => route('contact.index'),
      'is_new' => false,
      'keywords' => 'تواصل معنا بلاغ شكوى الدعم الفني',
    ],
    [
      'title' => 'تجربة الواجهات (عرض تجريبي)',
      'subtitle' => 'معاينة تفاعلية',
      'icon' => 'home',
      'href' => asset('demo/index.html'),
      'is_new' => false,
      'keywords' => 'تجربة الواجهات عرض تجريبي معاينة',
    ],
  ];
@endphp

<section class="ab-portal" aria-label="بوابة الخدمات الرئيسية">
  <form class="ab-search-wrap" role="search" action="{{ route('services.index') }}" method="GET">
    <label class="ab-search-label" for="ab-portal-search">بحث</label>
    <input
      id="ab-portal-search"
      type="search"
      name="q"
      class="ab-search-input"
      placeholder="اكتب هنا للبحث عن أي خدمة"
      autocomplete="off"
    >
    <button type="submit" class="ab-search-btn" aria-label="بحث عن خدمة">
      <x-icon name="search" />
    </button>
  </form>

  <div class="ab-categories">
    @foreach($categories as $category)
      <a href="{{ $category['href'] }}" class="ab-cat-card" data-ab-searchable="{{ $category['keywords'] }}">
        <span class="ab-cat-icon" aria-hidden="true">
          <x-icon :name="$category['icon']" />
        </span>
        <span class="ab-cat-title">{{ $category['title'] }}</span>
      </a>
    @endforeach
  </div>

  <h2 class="ab-section-heading">جميع الخدمات والوصول السريع</h2>

  <div class="ab-other-grid">
    @foreach($allServices as $item)
      <a href="{{ $item['href'] }}" class="ab-other-card" data-ab-searchable="{{ $item['keywords'] }}">
        @if($item['is_new'])
          <span class="ab-ribbon">جديد</span>
        @endif
        <span class="ab-other-icon" aria-hidden="true">
          <x-icon :name="$item['icon']" />
        </span>
        <span>{{ $item['title'] }}</span>
        <small>{{ $item['subtitle'] }}</small>
      </a>
    @endforeach
  </div>

  <div id="ab-search-empty" class="ab-empty-search" role="status">
    لا توجد خدمات مطابقة لعبارة البحث الحالية. جرّب كلمة أخرى أو افتح <a href="{{ route('services.index') }}">دليل الخدمات الكامل</a>.
  </div>
</section>
