@php
  $account = auth()->user();
  $dashboardRoute = $account ? route($account->role.'.dashboard') : route('home');
  $notificationsRoute = $account ? route($account->role.'.notifications.index') : null;
  $firstName = $account ? explode(' ', trim($account->name))[0] : null;
  $initials = $firstName ? mb_substr($firstName, 0, 1) : '';
@endphp

<header class="ab-header">
  <div class="ab-header-inner">
    <a class="ab-brand" href="{{ route('home') }}">
      <span class="ab-brand-emblem" aria-hidden="true">
        <img src="{{ asset('assets/images/logos/platform-logo-transparent.png') }}" alt="">
      </span>
      <span class="ab-brand-text">
        <strong>منصة الإصدار الآلي للوثائق</strong>
        <small>بوابة الخدمات الإلكترونية الموحدة</small>
      </span>
    </a>

    <nav class="ab-tiles" aria-label="التنقل السريع">
      @auth
        <a href="{{ $dashboardRoute }}" class="ab-tile {{ request()->routeIs('*.dashboard') ? 'is-active' : '' }}" title="{{ $account->name }}">
          <span class="ab-avatar" aria-hidden="true">{{ $initials }}</span>
          <span>{{ $firstName }}</span>
        </a>
        <a href="{{ $dashboardRoute }}" class="ab-tile {{ request()->routeIs('*.dashboard') ? 'is-active' : '' }}">
          <x-icon name="home" />
          <span>لوحة المعلومات</span>
        </a>
        <a href="{{ $account->role === 'citizen' ? route('citizen.data') : route('profile.edit') }}" class="ab-tile {{ request()->routeIs('profile.*', 'citizen.data') ? 'is-active' : '' }}">
          <x-icon name="user" />
          <span>تعديل المعلومات</span>
        </a>
        <a href="{{ $notificationsRoute }}" class="ab-tile {{ request()->routeIs('*.notifications.*') ? 'is-active' : '' }}">
          <x-icon name="bell" />
          <span>الإشعارات</span>
          <span class="ab-badge-count gov-notification-count">{{ $account->unreadNotifications()->count() }}</span>
        </a>
        <a href="{{ route('services.index') }}" class="ab-tile {{ request()->routeIs('services.*') ? 'is-active' : '' }}">
          <x-icon name="file" />
          <span>دليل الخدمات</span>
        </a>
        <form method="POST" action="{{ route('logout') }}" class="ab-tile-form ab-tile-logout">
          @csrf
          <button type="submit">
            <x-icon name="log-out" />
            <span>تسجيل الخروج</span>
          </button>
        </form>
      @else
        <a href="{{ route('services.index') }}" class="ab-tile {{ request()->routeIs('services.*') ? 'is-active' : '' }}">
          <x-icon name="file" />
          <span>دليل الخدمات</span>
        </a>
        <a href="{{ route('public.verify') }}" class="ab-tile {{ request()->routeIs('public.verify*') ? 'is-active' : '' }}">
          <x-icon name="shield" />
          <span>تحقق وثيقة</span>
        </a>
        <a href="{{ route('inquiry.reference') }}" class="ab-tile {{ request()->routeIs('inquiry.*') ? 'is-active' : '' }}">
          <x-icon name="search" />
          <span>الاستعلام</span>
        </a>
        <a href="{{ route('appointments.book') }}" class="ab-tile {{ request()->routeIs('appointments.*') ? 'is-active' : '' }}">
          <x-icon name="calendar" />
          <span>المواعيد</span>
        </a>
        <a href="{{ route('login') }}" class="ab-tile {{ request()->routeIs('login') ? 'is-active' : '' }}">
          <x-icon name="user" />
          <span>تسجيل الدخول</span>
        </a>
        <a href="{{ route('register') }}" class="ab-tile {{ request()->routeIs('register*') ? 'is-active' : '' }}">
          <x-icon name="plus" />
          <span>إنشاء حساب</span>
        </a>
      @endauth
    </nav>
  </div>
</header>
