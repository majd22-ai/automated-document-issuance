 @extends('layouts.public')

@section('title', 'الرئيسية - منصة الإصدار الآلي للوثائق الرسمية')

@section('content')
  <section class="gov-page-title" aria-labelledby="portal-title">
    <div class="gov-container"><h2 id="portal-title">بوابة الخدمات الإلكترونية</h2></div>
  </section>

  <section class="gov-welcome-section" id="about-platform">
    <div class="gov-container gov-welcome-grid">
      <div class="gov-welcome-copy">
        <h2>مرحبًا بكم في منصة الإصدار الآلي للوثائق الرسمية في الجمهورية اليمنية</h2>
        <h3>يسرّنا تقديم خدماتنا الإلكترونية من خلال منصة رقمية موحدة:</h3>
        <ul>
          <li>الاطلاع على متطلبات وإجراءات إصدار وتجديد بطاقة الهوية الشخصية.</li>
          <li>التعرف على خدمات إصدار وتجديد جوازات السفر.</li>
          <li>استعراض خدمات إصدار وتجديد رخص القيادة.</li>
          <li>تقديم الطلبات ومتابعة حالتها إلكترونيًا بعد تسجيل الدخول.</li>
        </ul>
        @guest
        <div class="gov-welcome-actions">
  <a href="{{ route('login') }}" class="btn btn-primary">
    تسجيل الدخول
  </a>

  <a href="{{ route('register') }}" class="btn btn-outline">
    التسجيل لأول مرة
  </a>
</div>
        @endguest
      </div>
      <div class="gov-welcome-picture" role="img" aria-label="مجمع الإصدار الآلي من الداخل">
        <x-responsive-image src="assets/images/banner/platform-interior.webp" class="gov-welcome-photo" sizes="(max-width:900px) calc(100vw - 32px), (max-width:1200px) 46vw, 560px" loading="eager" alt="" aria-hidden="true" />
        <div class="gov-picture-caption">اليمن | نحو خدمات رقمية أسهل</div>
      </div>
    </div>
  </section>

  <div class="gov-container"><div class="gold-divider"><span class="diamond"></span></div></div>

  <section class="gov-quick-actions-section" aria-label="وصول سريع للخدمات الأساسية">
    <div class="gov-container">
      <div class="gov-quick-actions">
        <a href="{{ route('public.verify') }}" class="gov-quick-action">
          <span class="gov-quick-action__icon" aria-hidden="true"><x-icon name="shield" /></span>
          <span class="gov-quick-action__text">
            <strong>التحقق من وثيقة</strong>
            <small>تحقق فوري برقم الوثيقة أو رمز QR</small>
          </span>
        </a>
        <a href="{{ route('e-services.index') }}" class="gov-quick-action">
          <span class="gov-quick-action__icon" aria-hidden="true"><x-icon name="briefcase" /></span>
          <span class="gov-quick-action__text">
            <strong>جميع الخدمات الإلكترونية</strong>
            <small>بحث وتصفية فورية حسب القطاع</small>
          </span>
        </a>
        <a href="{{ route('inquiry.reference') }}" class="gov-quick-action">
          <span class="gov-quick-action__icon" aria-hidden="true"><x-icon name="search" /></span>
          <span class="gov-quick-action__text">
            <strong>الاستعلام عن طلب</strong>
            <small>متابعة المعاملة بالرقم المرجعي</small>
          </span>
        </a>
        <a href="{{ route('inquiries.index') }}" class="gov-quick-action">
          <span class="gov-quick-action__icon" aria-hidden="true"><x-icon name="clipboard-list" /></span>
          <span class="gov-quick-action__text">
            <strong>الاستعلامات الموحدة</strong>
            <small>استعراض المعاملات حسب القطاع والحالة</small>
          </span>
        </a>
      </div>
    </div>
  </section>

  <section class="gov-services-section section" id="services">
    <div class="gov-container">
      <div class="section-header">
        <h2>خدمات المنصة</h2>
        <p>اختر القسم المطلوب للاطلاع على الخدمات والمتطلبات</p>
      </div>
      <div class="gov-services-grid">
        <a href="{{ url('/services/identity') }}" class="gov-service-card">
          <div class="gov-service-card__top">
            <div class="gov-service-icon" aria-hidden="true"><x-icon name="identity" /></div>
            <div class="gov-service-card__copy">
              <h3>خدمات مصلحة الأحوال المدنية</h3>
              <p>البطاقة الشخصية (إصدار، تجديد، بدل فاقد)، شهادات الميلاد والوفاة، القيد العائلي، وتصحيح السجل المدني.</p>
            </div>
          </div>
          <span class="gov-service-more">تصفح الخدمات <x-icon name="arrow-left" /></span>
        </a>
        <a href="{{ url('/services/passports') }}" class="gov-service-card">
          <div class="gov-service-card__top">
            <div class="gov-service-icon" aria-hidden="true"><x-icon name="passport" /></div>
            <div class="gov-service-card__copy">
              <h3>خدمات مصلحة الهجرة والجوازات والجنسية</h3>
              <p>إصدار جواز السفر، تجديد الجواز، وإصدار بدل فاقد أو تالف جواز سفر.</p>
            </div>
          </div>
          <span class="gov-service-more">تصفح الخدمات <x-icon name="arrow-left" /></span>
        </a>
        <a href="{{ route('services.driving-licenses') }}" class="gov-service-card">
          <div class="gov-service-card__top">
            <div class="gov-service-icon" aria-hidden="true"><x-icon name="car" /></div>
            <div class="gov-service-card__copy">
              <h3>خدمات الإدارة العامة للمرور والمركبات</h3>
              <p>رخص القيادة (إصدار، تجديد، بدل فاقد)، استمارة المركبة، نقل الملكية، والمخالفات المرورية.</p>
            </div>
          </div>
          <span class="gov-service-more">تصفح الخدمات <x-icon name="arrow-left" /></span>
        </a>

        <a href="{{ route('inquiry.reference') }}" class="gov-service-card">
          <div class="gov-service-card__top">
            <div class="gov-service-icon" aria-hidden="true"><x-icon name="file" /></div>
            <div class="gov-service-card__copy">
              <h3>خدمات الاستعلام والمتابعة</h3>
              <p>الاستعلام عن حالة الطلب ومتابعة مراحل إنجاز المعاملة باستخدام الرقم المرجعي.</p>
            </div>
          </div>
          <span class="gov-service-more">الاستعلام عن طلب <x-icon name="arrow-left" /></span>
        </a>
      </div>
    </div>
  </section>

  <section class="section" id="service-requirements" aria-labelledby="service-requirements-heading">
    <div class="gov-container">
      <div class="section-header">
        <h2 id="service-requirements-heading">متطلبات الخدمات</h2>
        <p>اختر الخدمة لمعرفة المعلومات المتاحة وحالة اعتماد متطلباتها.</p>
      </div>
      <p class="gov-demo-note" role="note">متطلبات ورسوم الخدمات قيد المطابقة والاعتماد من الجهات المختصة. لا تعتمد أي قائمة أو مبلغ غير موثق بمرجع رسمي حديث، ولا تعني المعلومات المعروضة أن الخدمة مفعّلة.</p>

      <div class="gov-services-grid gov-requirements-groups">
        @foreach([
          ['title'=>'متطلبات خدمات مصلحة الهجرة والجوازات والجنسية','icon'=>'passport','route'=>'services.passports.show','items'=>['first-issue'=>'متطلبات إصدار جواز سفر لأول مرة','renewal'=>'متطلبات تجديد جواز سفر']],
          ['title'=>'متطلبات خدمات الإدارة العامة للمرور','icon'=>'car','route'=>'services.driving-licenses.show','items'=>['first-issue'=>'متطلبات إصدار رخصة قيادة لأول مرة','renewal'=>'متطلبات تجديد رخصة قيادة'],'extra_links'=>[['href'=>'https://trye.gov.ye/services/servicesGuide','label'=>'دليل الخدمات المرورية الرسمي']]],
          ['title'=>'الاستعلام والمتابعة','icon'=>'calendar','items'=>[],'extra_links'=>[['href'=>route('inquiry.reference'),'label'=>'الاستعلام عن طلب ومتابعته'],['href'=>'https://www.cra.gov.ye/home','label'=>'موقع المصلحة: معلومات عامة عن الاستعلام']]],
          ['title'=>'متطلبات خدمات مصلحة الأحوال المدنية','icon'=>'identity','route'=>'services.identity.show','items'=>['first-issue'=>'متطلبات إصدار بطاقة شخصية لأول مرة','renewal'=>'متطلبات تجديد بطاقة شخصية','lost-replacement'=>'متطلبات إصدار بطاقة شخصية بدل فاقد'],'extra_links'=>[['href'=>route('services.civil-registry.guide','birth').'#civil-registry-requirements','label'=>'متطلبات شهادة الميلاد'],['href'=>'https://www.cra.gov.ye/home','label'=>'المصدر الرسمي المتاح — موقع مصلحة الأحوال المدنية']]],
        ] as $group)
        <details class="gov-requirements-group">
          <summary><span class="gov-service-icon" aria-hidden="true"><x-icon :name="$group['icon']" /></span><span>{{ $group['title'] }}</span><x-icon name="chevron-down" /></summary>
          <nav aria-label="{{ $group['title'] }}">
            @foreach($group['items'] as $type=>$label)
              <a href="{{ route($group['route'], $type).'#requirements' }}">{{ $label }} <x-icon name="arrow-left" /></a>
            @endforeach
            @foreach($group['extra_links'] ?? [] as $extra)
              <a href="{{ $extra['href'] }}" @if(str_starts_with($extra['href'], 'https://')) target="_blank" rel="noopener noreferrer" @endif>{{ $extra['label'] }} <x-icon name="arrow-left" /></a>
            @endforeach
          </nav>
          @if($group['icon'] === 'identity')<p>موقع المصلحة يذكر الخدمات الإلكترونية وحجز المواعيد والاستعلام عن المعاملات، لكنه لا يورد في الصفحة المرجعية المتاحة قائمة تفصيلية معتمدة للشروط أو الرسوم.</p>@endif
          @if($group['icon'] === 'passport')<p id="passport-reference-pending">لم يتوفر ضمن المراجع المرسلة رابط رسمي يحدد متطلبات ورسوم خدمات الجوازات.</p>@endif
          @if($group['icon'] === 'car')<p>الدليل الرسمي يتيح استعراض الخدمات المرورية، لكن تفاصيل الخدمة ورسومها تحتاج مراجعة واعتمادًا لكل معاملة.</p>@endif
          @if($group['icon'] === 'calendar')<p>المواعيد والاستعلام وظائف مساندة؛ لا تُعرض هنا شروط أو رسوم إضافية غير موثقة.</p>@endif
        </details>
        @endforeach
      </div>
    </div>
  </section>

  <section class="section" id="faq" aria-labelledby="faq-heading">
    <div class="gov-container">
      <div class="section-header">
        <h2 id="faq-heading">الأسئلة الشائعة</h2>
        <p>إجابات مختصرة حول استخدام النموذج التجريبي.</p>
      </div>
      <details class="card">
        <summary>كيف أقدم طلبًا جديدًا؟</summary>
        <p>سجّل الدخول بحساب مواطن، ثم افتح «بوابة الخدمات» واختر الخدمة المطلوبة، وأدخل البيانات وأرفق المستندات وأكد إرسال الطلب.</p>
      </details>
      <details class="card">
        <summary>كيف أتابع طلبي أو أستكمل النواقص؟</summary>
        <p>يمكنك الاستعلام مباشرة عبر قائمة «الاستعلام ← الاستعلام عن حالة طلب» باستخدام الرقم المرجعي، أو اختيار «الاستعلام عن جميع طلباتي» بعد تسجيل الدخول لعرض كل طلباتك وحالتها وسجل المراجعة. وإذا طُلب استكمال نواقص يمكنك تعديل الحقول أو المرفقات المسموح بها وإعادة الإرسال.</p>
      </details>
      <details class="card">
        <summary>هل الدفع والوثائق في المنصة حقيقية؟</summary>
        <p>لا، المنصة نموذج أكاديمي. الدفع والوثائق محاكاة فقط؛ استخدم بيانات وملفات تجريبية، ولا تُدخل بيانات مالية حقيقية.</p>
      </details>
      <details class="card">
        <summary>أين تُحفظ الطلبات والمرفقات التجريبية؟</summary>
        <p>تُحفظ طلبات الحساب في قاعدة بيانات المشروع، وتُرفع مرفقاتها إلى مساحة خاصة لا يطلع عليها إلا المستخدمون المخوّلون.</p>
      </details>
    </div>
  </section>

  <section class="gov-notice-section" id="contact">
    <div class="gov-container">
      <p><strong>تنويه:</strong> هذه المنصة نموذج لمشروع تخرج أكاديمي، ولا تمثل جهة حكومية مخوّلة قانونيًا بإصدار الوثائق الرسمية.</p>
    </div>
  </section>
  @include('components.location-map')
@endsection
