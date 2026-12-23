@php
  $steps = [
    1 => 'تقديم بلاغ فقدان البطاقة',
    2 => 'استلام سند إثبات البلاغ',
    3 => 'تقديم طلب محاكاة النشر',
    4 => 'استلام إفادة محاكاة النشر',
    5 => 'إصدار حافظة مستندات PDF',
    6 => 'التحقق في خدمة بدل فاقد أو تالف',
  ];
  $active = (int) ($currentStep ?? 1);
@endphp
<div class="sim-lost-banner" role="note">
  <strong>تنويه هام:</strong> هذه منصة محاكاة تعليمية وليست نظامًا حكوميًا حقيقيًا. جميع البلاغات والأرقام والأختام والتوقيعات والإعلانات والمستندات تجريبية ولا تصلح للاستخدام لدى الجهات الحكومية.
</div>
<ol class="sim-steps" aria-label="مراحل معاملة محاكاة فقدان البطاقة الشخصية">
  @foreach($steps as $num => $label)
    <li class="{{ $active > $num ? 'is-done' : ($active === $num ? 'is-current' : '') }}" @if($active === $num) aria-current="step" @endif>
      <span class="sim-step-num" aria-hidden="true">{{ $active > $num ? '✓' : $num }}</span>
      <span>{{ $label }}</span>
    </li>
  @endforeach
</ol>
