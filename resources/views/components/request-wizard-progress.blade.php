@php
  $steps = $steps ?? [
    'مقدم الطلب',
    ...match ($service->code) {
      'birth-certificate-first-issue' => ['بيانات المولود', 'الوالدان وقيد الميلاد'],
      'license-first-issue' => ['الرخصة والسكن', 'بيانات الأقارب'],
      default => ['بيانات الخدمة'],
    },
    'المرفقات والملاحظات',
    'المراجعة والإرسال',
  ];
  $currentStep = ($atReview ?? false) ? count($steps) : ($currentStep ?? null);
@endphp
<div data-request-progress @if(!isset($currentStep)) hidden @endif>
  <p data-request-position role="status">@isset($currentStep)الخطوة {{ $currentStep }} من {{ count($steps) }}@endisset</p>
  <nav aria-label="مراحل الطلب">
    <ol class="identity-progress request-progress">
      @foreach($steps as $title)
        <li @if(($currentStep ?? null) === $loop->iteration) class="is-current" aria-current="step" @endif>
          <span>{{ $loop->iteration }}</span>{{ $title }}
        </li>
      @endforeach
    </ol>
  </nav>
  <progress aria-label="تقدم الطلب" max="{{ count($steps) }}" value="{{ $currentStep ?? 1 }}"></progress>
</div>
