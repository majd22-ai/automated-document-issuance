@extends('layouts.public')
@section('title', 'نظام محاكاة إجراءات فقدان البطاقة الشخصية')
@push('styles')
<link rel="stylesheet" href="{{ asset('css/lost-card-simulation.css') }}?v={{ filemtime(public_path('css/lost-card-simulation.css')) }}">
@endpush
@push('scripts')
<script src="{{ asset('js/lost-card-simulation.js') }}?v={{ filemtime(public_path('js/lost-card-simulation.js')) }}" defer></script>
@endpush
@section('content')
<section class="section sim-lost-page">
  <div class="container">
    <div class="ops-page-head">
      <h1>نظام محاكاة إجراءات فقدان البطاقة الشخصية</h1>
      <p class="ops-help">محاكاة متكاملة لتقديم بلاغ فقدان في قسم الشرطة، ونشر إعلان الفقدان في صحيفة الثورة، وإصدار حافظة مستندات PDF موحدة لاستخدامها في خدمة بدل فاقد أو تالف.</p>
    </div>

    @include('operations.messages')
    @include('simulations.lost-card._steps', ['currentStep' => $currentStep])

    <div class="sim-grid-2">
      <article class="sim-card">
        <h2>1. بلاغ فقدان بطاقة شخصية – محاكاة قسم الشرطة</h2>
        <p>تتيح هذه الخدمة للمواطن محاكاة تقديم بلاغ عن فقدان البطاقة الشخصية، والحصول على سند إثبات بلاغ تجريبي برقم قيد فريد.</p>
        <div class="sim-actions">
          <a class="btn btn-primary" href="{{ route('simulation.lost-card.police.create') }}">تقديم بلاغ فقدان جديد</a>
        </div>
      </article>

      <article class="sim-card">
        <h2>2. محاكاة نشر إعلان فقدان بطاقة شخصية – صحيفة الثورة</h2>
        <p>تتيح هذه الخدمة محاكاة إجراءات تقديم إعلان فقدان بطاقة شخصية للنشر الصحفي، واستلام رقم قيد نشر تجريبي وإفادة محاكاة.</p>
        <div class="sim-actions">
          <a class="btn btn-primary" href="{{ route('simulation.lost-card.publication.start') }}">بدء محاكاة نشر الإعلان</a>
        </div>
      </article>
    </div>

    <article class="sim-card">
      <h2>3. الربط مع خدمة بدل فاقد أو تالف البطاقة الشخصية</h2>
      <p>بعد إتمام المرحلتين واستلام رقم البلاغ ورقم قيد النشر (أو حافظة المستندات PDF)، انتقل إلى خدمة استخراج بطاقة شخصية بدل فاقد أو تالف للتحقق من المستندين واستكمال الطلب.</p>
      <div class="sim-actions">
        <a class="btn btn-primary" href="{{ route('citizen.lost-cards.index') }}">الانتقال إلى خدمة بدل فاقد أو تالف</a>
      </div>
    </article>

    @if($reports->isNotEmpty())
      <article class="sim-card">
        <h2>سجل بلاغات الفقدان التجريبية الخاصة بك</h2>
        <div class="ops-table-wrap" tabindex="0" role="region" aria-label="سجل بلاغات الفقدان">
          <table>
            <thead>
              <tr>
                <th scope="col">رقم البلاغ</th>
                <th scope="col">تاريخ الفقدان</th>
                <th scope="col">مكان الفقدان</th>
                <th scope="col">الحالة</th>
                <th scope="col">الإجراءات</th>
              </tr>
            </thead>
            <tbody>
              @foreach($reports as $r)
                <tr>
                  <td dir="ltr"><strong>{{ $r->report_number }}</strong></td>
                  <td dir="ltr">{{ $r->loss_date?->format('Y-m-d') }}</td>
                  <td>{{ $r->loss_location }}</td>
                  <td><span class="ops-status">{{ $r->statusLabel() }}</span></td>
                  <td class="sim-actions" style="margin-top:0;">
                    <a class="btn btn-outline" href="{{ route('simulation.lost-card.police.show', $r) }}">عرض السند</a>
                    @if($r->latestPublication)
                      <a class="btn btn-outline" href="{{ route('simulation.lost-card.publication.show', $r->latestPublication) }}">إفادة النشر</a>
                      @if($r->latestPublication->bundle)
                        <a class="btn btn-primary" href="{{ route('simulation.lost-card.bundle.show', $r->latestPublication->bundle) }}">حافظة PDF</a>
                      @endif
                    @else
                      <a class="btn btn-primary" href="{{ route('simulation.lost-card.publication.start', ['report' => $r->report_number]) }}">الانتقال للنشر</a>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </article>
    @endif
  </div>
</section>
@endsection
