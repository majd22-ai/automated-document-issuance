@php
  $menus = [
    [
      'id' => 'services',
      'label' => 'بوابة الخدمات',
      'icon' => 'briefcase',
      'items' => [
        ['الخدمات الإلكترونية الشاملة', route('e-services.index'), 'تصفح جميع القطاعات والخدمات'],
        ['خدمات الهوية والأحوال المدنية', route('services.identity'), ''],
        ...(\App\Services\LostCardWorkflow::enabled() ? [['بلاغ فقدان البطاقة الشخصية', route('citizen.lost-cards.index'), '']] : []),
        ['خدمات جوازات السفر', route('services.passports'), ''],
        ['خدمات المرور والمركبات', route('services.driving-licenses'), ''],
        ['إصدار رخصة قيادة جديدة (إلكترونية)', route('citizen.license.index'), 'استرجاع السجل المدني وأكواد الاختبارات'],
        ['الأنظمة والجهات المرتبطة', route('partners.hub'), 'بوابة المستشفيات ومراكز الاختبارات والمرور'],
      ],
    ],
    [
      'id' => 'requirements',
      'label' => 'متطلبات الخدمات',
      'icon' => 'clipboard-list',
      'items' => [
        [
          'متطلبات الهوية الوطنية',
          route('services.identity').'#requirements',
          'الإصدار لأول مرة والتجديد وتحديث البيانات',
        ],
        [
          'متطلبات جواز السفر',
          route('services.passports').'#requirements',
          'إصدار وتجديد جواز السفر',
        ],
        [
          'متطلبات رخصة القيادة',
          route('services.driving-licenses').'#requirements',
          'إصدار وتجديد رخصة القيادة',
        ],
      ],
    ],
    [
      'id' => 'inquiry',
      'label' => 'الاستعلام',
      'icon' => 'search',
      'items' => [
        [
          'قسم الاستعلامات الموحد',
          route('inquiries.index'),
          'البحث والتصفية حسب القطاع والخدمة والحالة',
        ],
        [
          'الاستعلام عن حالة طلب',
          route('inquiry.reference'),
          'متابعة معاملة محددة باستخدام رقم الطلب المرجعي',
        ],
        [
          'الاستعلام عن جميع طلباتي',
          route('inquiry.mine'),
          'عرض المعاملات المرتبطة بالرقم الوطني',
        ],
      ],
    ],
    [
      'id' => 'contact',
      'label' => 'تواصل معنا',
      'icon' => 'phone',
      'items' => [
        ['نموذج التواصل العام', route('contact.index'), 'إرسال استفسار أو رسالة إلى إدارة المنصة'],
        ['تقديم بلاغ إلى الجهة المعنية', route('contact.report'), 'إحالة بلاغ للأحوال المدنية أو الجوازات أو المرور'],
        ['تقديم شكوى', route('contact.complaint'), 'تقديم شكوى رسمية — خاص بالمواطنين'],
        ['الإبلاغ عن مشكلة تقنية', route('help.technical-issue'), 'الإبلاغ عن خلل فني أو خطأ في الواجهة'],
      ],
    ],
  ];
@endphp

<header class="gov-site-header">
  <div class="gov-contact-strip">
    <div class="gov-container gov-contact-inner">
      منصة تجريبية أكاديمية وليست جهة حكومية لإصدار الوثائق
    </div>
  </div>

  <nav class="gov-main-nav" aria-label="القائمة الرئيسية">
    <div class="gov-container gov-nav-inner">

      <button
        type="button"
        class="gov-nav-toggle"
        aria-expanded="false"
        aria-controls="gov-navigation"
      >
        <x-icon name="menu" /> القائمة
      </button>

      <div class="gov-nav-links" id="gov-navigation">

        <a
          class="gov-nav-link {{ request()->routeIs('home') ? 'is-active' : '' }}"
          href="{{ route('home') }}"
        >
          <x-icon name="home" /> الرئيسية
        </a>

        @foreach($menus as $menu)
          <div class="gov-nav-dropdown" data-menu="{{ $menu['id'] }}">
            <button
              type="button"
              class="gov-nav-link gov-dropdown-trigger"
              aria-expanded="false"
              aria-controls="gov-{{ $menu['id'] }}-menu"
            >
              <x-icon name="{{ $menu['icon'] }}" /> {{ $menu['label'] }}
              <span class="gov-caret" aria-hidden="true"><x-icon name="chevron-down" /></span>
            </button>

            <div
              class="gov-dropdown-content"
              id="gov-{{ $menu['id'] }}-menu"
            >
              @foreach($menu['items'] as [$title, $href, $description])
                <a href="{{ $href }}">
                  <span>{{ $title }}</span>

                  @if($description)
                    <small>{{ $description }}</small>
                  @endif
                </a>
              @endforeach
            </div>
          </div>
        @endforeach

        @auth
          @include('components.account-navigation')
        @endauth
      </div>
    </div>
  </nav>
</header>
