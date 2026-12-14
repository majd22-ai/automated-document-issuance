@php
  $account = auth()->user();
  $employeeAccount = $account->role === 'employee';
  $adminAccount = $account->role === 'admin';
  $citizenAccount = $account->role === 'citizen';
  $accountNameParts = preg_split('/\s+/u', trim($account->name), -1, PREG_SPLIT_NO_EMPTY);
  $accountLabel = implode(' ', array_slice($accountNameParts, 0, 2));
  $rolePrefix = $adminAccount ? 'المدير' : ($employeeAccount ? 'الموظف' : 'المواطن');
  $firstWord = $accountNameParts[0] ?? '';
  $displayAccountTitle = in_array($firstWord, ['مدير', 'المدير', 'موظف', 'الموظف', 'الوكيل', 'مواطن', 'المواطن'], true)
    ? ($accountLabel ?: $rolePrefix)
    : trim($rolePrefix.' '.$accountLabel);
  $unreadCount = $account->unreadNotifications()->count();
  $inboxRoute = $account->role.'.notifications.index';
@endphp
<div class="gov-nav-dropdown gov-account-dropdown" data-menu="account">
  <button type="button" class="gov-nav-link gov-dropdown-trigger" aria-expanded="false" aria-controls="gov-account-menu" title="{{ $account->name }}">
    <x-icon name="user" /><span class="gov-account-label">{{ $displayAccountTitle }}</span>
    <span class="gov-caret" aria-hidden="true"><x-icon name="chevron-down" /></span>
  </button>
  <div class="gov-dropdown-content gov-account-menu" id="gov-account-menu">
    <a href="{{ route('profile.edit') }}" @if(request()->routeIs('profile.edit')) aria-current="page" @endif>
      <x-icon name="user" style="color: var(--primary-gold);" /> الملف الشخصي
    </a>
    @if($adminAccount)
      <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>الإدارة والرقابة</a>
    @elseif($employeeAccount)
      @unless(request()->routeIs('employee.*','profile.*','identity-workflow.*'))
        @php
          $residenceOnly = \App\Models\NeighborhoodOfficial::residenceOnly($account);
          $modules = app(\App\Services\Workspace\EmployeeWorkspace::class)->modules($account);
          $visibleModules = array_values(array_filter($modules, fn ($item) =>
        (!$residenceOnly || in_array($item['route'], ['employee.dashboard', 'employee.notifications.index', 'employee.neighborhood-attestations.index'], true))
        && ($item['key'] !== 'slots' || $account->can('manage', \App\Models\AppointmentSlot::class))
        && ($item['key'] !== 'residence' || \App\Services\IdentityAttestations::enabled())
    ));
        @endphp
        @foreach($visibleModules as $item)
        <a href="{{ route($item['route']) }}">{{ $item['label'] }}</a>
        @endforeach
      @endunless
    @elseif($citizenAccount)
      <a href="{{ route('citizen.account.status') }}" @if(request()->routeIs('citizen.account.status')) aria-current="page" @endif>تفعيل حسابي</a>
    @endif
    <form method="POST" action="{{ route('logout') }}" class="gov-account-logout">@csrf<button type="submit"><x-icon name="log-out" /> تسجيل الخروج</button></form>
  </div>
</div>
@if($inboxRoute)<a class="gov-nav-link" href="{{ route($inboxRoute) }}">الإشعارات <span class="gov-notification-count" data-count="{{ $unreadCount }}" aria-label="عدد الإشعارات غير المقروءة">{{ $unreadCount }}</span></a>@endif
