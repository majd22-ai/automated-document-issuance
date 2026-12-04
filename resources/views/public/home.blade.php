@extends('layouts.public')

@section('title', 'البوابة الوطنية الموحدة - منصة الإصدار الآلي للوثائق الرسمية')

@section('content')
  <div class="nat-page">
    {{-- Sovereign Hero --}}
    <section class="nat-hero" aria-labelledby="nat-hero-title">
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
                <strong>الجمهورية اليمنية — وزارة الداخلية</strong>
                <span>المنصة الوطنية الموحدة للخدمات الرقمية</span>
              </div>
            </div>

            <h1 id="nat-hero-title" class="nat-hero-title">
              البوابة الوطنية السيادية <span>للإصدار الآلي للوثائق الرسمية</span>
            </h1>

            <p class="nat-hero-desc">
              منصة حكومية رقمية موحدة تمثل البنية السيادية للدولة في إدارة وإصدار الوثائق والمحررات الرسمية إلكترونيًا، وتربط الجهات المختصة ضمن بيئة آمنة وموثوقة تضمن سرعة الإنجاز وحفظ الحقوق والخصوصية لكل مواطن.
            </p>

            <div class="nat-hero-actions">
              @guest
                <a href="{{ route('login') }}" class="nat-btn-gold">
                  <x-icon name="user" />
                  <span>الدخول إلى البوابة الوطنية</span>
                </a>
                <a href="{{ route('register') }}" class="nat-btn-glass">
                  <x-icon name="identity" />
                  <span>إنشاء حساب مواطن</span>
                </a>
              @else
                <a href="{{ route('citizen.dashboard') }}" class="nat-btn-gold">
                  <x-icon name="home" />
                  <span>الانتقال إلى لوحة الخدمات</span>
                </a>
              @endguest
            </div>

            <div class="nat-hero-highlights">
              <span class="nat-hero-highlight">
                <x-icon name="shield" />
                <span>بنية سيادية مشفرة ومعتمدة</span>
              </span>
              <span class="nat-hero-highlight">
                <x-icon name="check" />
                <span>تحقق رقمي فوري للوثائق</span>
              </span>
              <span class="nat-hero-highlight">
                <x-icon name="clipboard-list" />
                <span>تتبع شفاف لجميع المعاملات</span>
              </span>
            </div>
          </div>

          <div class="nat-hero-visual">
            <div class="nat-hero-image-wrap">
              <img src="{{ asset('assets/images/banner/unified-issuance-building.webp') }}" alt="المقر الموحد للإصدار الآلي للوثائق">
            </div>
            <div class="nat-hero-caption">
              <div>
                <strong>مركز الإصدار الرقمي الموحد</strong>
                <span>تكامل مؤسسي بين قطاعات الدولة لتبسيط إجراءات المواطن</span>
              </div>
              <x-icon name="shield" />
            </div>
          </div>
        </div>
      </div>
    </section>

    {{-- Sovereign Pillars --}}
    <div class="nat-pillars-wrap">
      <div class="nat-container">
        <div class="nat-pillars-grid">
          <article class="nat-pillar-card">
            <div class="nat-pillar-icon"><x-icon name="shield" /></div>
            <h3>سيادة وأمان رقمي</h3>
            <p>تعمل المنصة وفق ضوابط أمنية صارمة لحماية السجلات الوطنية والبيانات الشخصية للمواطنين ومنع التزوير.</p>
          </article>

          <article class="nat-pillar-card">
            <div class="nat-pillar-icon"><x-icon name="briefcase" /></div>
            <h3>تكامل حكومي موحد</h3>
            <p>تجمع القطاعات الأمنية والمدنية والمرورية في قناة رقمية واحدة تغني عن تعدد المراجعات الورقية.</p>
          </article>

          <article class="nat-pillar-card">
            <div class="nat-pillar-icon"><x-icon name="clipboard-list" /></div>
            <h3>حوكمة وشفافية كاملة</h3>
            <p>سجل إلكتروني دقيق لكل طلب وموافقة، مع متابعة لحظية لحالة المعاملة من التقديم حتى الإصدار.</p>
          </article>

          <article class="nat-pillar-card">
            <div class="nat-pillar-icon"><x-icon name="check" /></div>
            <h3>تحقق رسمي فوري</h3>
            <p>كل وثيقة صادرة عبر المنصة مرتبطة برمز تحقق إلكتروني يتيح التحقق من صحتها وموثوقيتها.</p>
          </article>
        </div>
      </div>
    </div>

    {{-- National Vision & Identity --}}
    <section class="nat-section" aria-labelledby="nat-vision-title">
      <div class="nat-container">
        <div class="nat-vision-grid">
          <div class="nat-vision-media">
            <img src="{{ asset('assets/images/banner/platform-interior.webp') }}" alt="بيئة التحول الرقمي الحكومي في المنصة الوطنية">
            <div class="nat-vision-badge">
              <strong>رؤية التحول الرقمي الوطني</strong>
              <span>الانتقال من الإجراءات الورقية التقليدية إلى منظومة حكومية ذكية تخدم المواطن بكرامة وكفاءة</span>
            </div>
          </div>

          <div class="nat-vision-copy">
            <span class="nat-eyebrow">الهوية الوطنية للمنصة</span>
            <h2 id="nat-vision-title">مشروع دولة لبناء ثقة رقمية مستدامة بين المواطن والمؤسسة الرسمية</h2>
            <p>
              أُنشئت منصة الإصدار الآلي للوثائق الرسمية لتكون الواجهة الرقمية المعتمدة للدولة في توثيق المعاملات المدنية والأمنية. ترتكز المنصة على توحيد معايير الهوية الوطنية، وضمان دقة السجلات، وتيسير وصول المواطنين إلى حقوقهم الوثائقية من أي مكان دون عناء.
            </p>

            <div class="nat-values-list">
              <div class="nat-value-item">
                <x-icon name="identity" />
                <div>
                  <strong>مرجعية وطنية موحدة</strong>
                  <span>ربط مباشر مع السجلات الرسمية المعتمدة للدولة.</span>
                </div>
              </div>
              <div class="nat-value-item">
                <x-icon name="file" />
                <div>
                  <strong>دقة وتوثيق إلكتروني</strong>
                  <span>اعتماد الوثائق رقميًا مع حفظ كامل للأرشيف الرسمي.</span>
                </div>
              </div>
              <div class="nat-value-item">
                <x-icon name="calendar" />
                <div>
                  <strong>استمرارية على مدار الساعة</strong>
                  <span>بوابة متاحة دائمًا لتقديم الطلبات ومتابعتها عن بُعد.</span>
                </div>
              </div>
              <div class="nat-value-item">
                <x-icon name="phone" />
                <div>
                  <strong>تجربة ميسرة للجميع</strong>
                  <span>واجهة واضحة ومتوافقة مع الهواتف والأجهزة اللوحية والحواسيب.</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    {{-- Participating State Sectors (Informational Overview) --}}
    <section class="nat-section nat-section-alt" aria-labelledby="nat-sectors-title">
      <div class="nat-container">
        <div class="nat-section-header">
          <span class="nat-eyebrow">المنظومة المؤسسية للدولة</span>
          <h2 id="nat-sectors-title">القطاعات السيادية المرتبطة بالمنصة الوطنية</h2>
          <p>
            تعمل المنصة كجسر رقمي يربط بين المواطن والجهات الحكومية المختصة، حيث يتولى كل قطاع اختصاصه السيادي وفق اللوائح والأنظمة المعتمدة بعد تسجيل الدخول إلى حساب المواطن.
          </p>
        </div>

        <div class="nat-sectors-grid">
          <article class="nat-sector-card">
            <div class="nat-sector-icon"><x-icon name="identity" /></div>
            <div class="nat-sector-body">
              <h3>قطاع الأحوال المدنية والسجل المدني</h3>
              <p>الجهة المسؤولة عن توثيق الهوية الوطنية والوقائع المدنية وسجلات الأسرة، بما يضمن حفظ البيانات الشخصية وتحديثها بدقة سيادية.</p>
            </div>
          </article>

          <article class="nat-sector-card">
            <div class="nat-sector-icon"><x-icon name="passport" /></div>
            <div class="nat-sector-body">
              <h3>مصلحة الهجرة والجوازات والجنسية</h3>
              <p>القطاع المعني بوثائق السفر الرسمية وتنظيم معاملات الجوازات والتنقل الدولي وفق المعايير الأمنية المعتمدة.</p>
            </div>
          </article>

          <article class="nat-sector-card">
            <div class="nat-sector-icon"><x-icon name="car" /></div>
            <div class="nat-sector-body">
              <h3>الإدارة العامة للمرور</h3>
              <p>الجهة المختصة بتنظيم وثائق المركبات ورخص القيادة والسلامة المرورية وربطها بالسجل الرقمي الموحد.</p>
            </div>
          </article>

          <article class="nat-sector-card">
            <div class="nat-sector-icon"><x-icon name="shield" /></div>
            <div class="nat-sector-body">
              <h3>قطاع الأمن العام والسلامة الوطنية</h3>
              <p>الجهة المعنية بالشهادات الأمنية والتصاريح والتقارير الرسمية وبلاغات الفقدان، تعزيزًا للأمن المجتمعي وسيادة القانون.</p>
            </div>
          </article>
        </div>
      </div>
    </section>

    {{-- Digital Issuance Lifecycle --}}
    <section class="nat-section" aria-labelledby="nat-journey-title">
      <div class="nat-container">
        <div class="nat-section-header">
          <span class="nat-eyebrow">آلية العمل الرسمية</span>
          <h2 id="nat-journey-title">رحلة إصدار الوثيقة عبر البوابة الوطنية</h2>
          <p>إجراءات رقمية متسلسلة تضمن التحقق من الهوية، واعتماد الجهة المختصة، وتسليم الوثيقة الموثقة بأعلى معايير الجودة.</p>
        </div>

        <div class="nat-steps-grid">
          <article class="nat-step-card">
            <div class="nat-step-num">١</div>
            <h3>توثيق الهوية والدخول</h3>
            <p>ينشئ المواطن حسابه الوطني بالرقم الوطني ويسجل الدخول للوصول إلى بوابته الشخصية المؤمنة.</p>
          </article>

          <article class="nat-step-card">
            <div class="nat-step-num">٢</div>
            <h3>تقديم الطلب إلكترونيًا</h3>
            <p>تُختار الخدمة المطلوبة من داخل لوحة المواطن وتُستوفى البيانات والمرفقات المطلوبة إلكترونيًا.</p>
          </article>

          <article class="nat-step-card">
            <div class="nat-step-num">٣</div>
            <h3>المراجعة والاعتماد الرسمي</h3>
            <p>تتولى الجهة المختصة تدقيق الطلب والتحقق من استيفاء الشروط النظامية وإصدار الموافقة.</p>
          </article>

          <article class="nat-step-card">
            <div class="nat-step-num">٤</div>
            <h3>الإصدار والتحقق الرقمي</h3>
            <p>تصدر الوثيقة الرسمية برمز تحقق إلكتروني معتمد مع إشعار فوري وإمكانية الطباعة والتحقق.</p>
          </article>
        </div>
      </div>
    </section>

    {{-- Sovereign Security & Trust --}}
    <section class="nat-trust" aria-labelledby="nat-trust-title">
      <div class="nat-container">
        <div class="nat-section-header">
          <span class="nat-eyebrow">الأمان والموثوقية السيادية</span>
          <h2 id="nat-trust-title">معايير حماية البيانات والوثائق الوطنية</h2>
          <p>تلتزم المنصة بتطبيق ضوابط الأمن السيبراني وحماية الخصوصية لضمان سلامة السجلات الحكومية ومصداقية كل محرر رسمي.</p>
        </div>

        <div class="nat-trust-grid">
          <article class="nat-trust-card">
            <x-icon name="shield" />
            <h3>حماية الوصول وصلاحيات التحقق</h3>
            <p>لا تظهر الخدمات التنفيذية أو البيانات الحساسة للعامة، بل تُتاح حصرًا بعد التحقق من هوية المستخدم وتسجيل دخوله.</p>
          </article>

          <article class="nat-trust-card">
            <x-icon name="search" />
            <h3>التحقق الإلكتروني من الوثائق</h3>
            <p>تُزود الوثائق الصادرة بمرجع رقمي فريد يمكّن الجهات الرسمية والمواطنين من التأكد من صحتها وعدم التلاعب بها.</p>
          </article>

          <article class="nat-trust-card">
            <x-icon name="clipboard-list" />
            <h3>سجل تدقيق ورقابة مؤسسية</h3>
            <p>تُسجل كافة العمليات ومراحل المراجعة ضمن سجل مؤسسي محوكم يضمن الشفافية والمساءلة الإدارية.</p>
          </article>
        </div>
      </div>
    </section>

    {{-- Closing Sovereign CTA --}}
    <section class="nat-section" aria-labelledby="nat-cta-title">
      <div class="nat-container">
        <div class="nat-cta-box">
          <div class="nat-cta-copy">
            <h2 id="nat-cta-title">ابدأ استخدام البوابة الوطنية للخدمات الرقمية</h2>
            <p>سجّل الدخول إلى حسابك الوطني لاستعراض جميع الخدمات الحكومية المتاحة وتقديم طلباتك ومتابعتها إلكترونيًا بكل أمان.</p>
          </div>
          <div class="nat-cta-actions">
            @guest
              <a href="{{ route('login') }}" class="nat-btn-primary">
                <span>تسجيل الدخول</span>
                <x-icon name="arrow-left" />
              </a>
              <a href="{{ route('register') }}" class="nat-btn-secondary">
                <span>إنشاء حساب جديد</span>
              </a>
            @else
              <a href="{{ route('citizen.dashboard') }}" class="nat-btn-primary">
                <span>الدخول إلى لوحة الخدمات</span>
                <x-icon name="arrow-left" />
              </a>
            @endguest
          </div>
        </div>
      </div>
    </section>
  </div>
@endsection
