@extends('layouts.public')

@php
  $titles = [
    'contact' => 'تواصل معنا',
    'report' => 'تقديم بلاغ إلى الجهة المعنية',
    'complaint' => 'تقديم شكوى — خاص بالمواطنين',
    'technical' => 'الإبلاغ عن مشكلة تقنية',
  ];

  $headings = [
    'contact' => 'نموذج التواصل العام',
    'report' => 'تقديم بلاغ إلى الجهة المعنية',
    'complaint' => 'تقديم شكوى رسمية',
    'technical' => 'الإبلاغ عن مشكلة تقنية',
  ];

  $subtitles = [
    'contact' => 'أرسل استفسارك أو ملاحظتك إلى إدارة المنصة وسيتولى الفريق المختص مراجعتها.',
    'report' => 'وجّه بلاغك مباشرة إلى الجهة المعنية مع توضيح التفاصيل الأساسية.',
    'complaint' => 'سجّل تفاصيل شكواك ليتم فحصها ومتابعتها عبر القنوات المعتمدة.',
    'technical' => 'صف المشكلة التقنية وخطوات حدوثها لمساعدة فريق الدعم في معالجتها.',
  ];

  $submitLabels = [
    'contact' => 'إرسال الرسالة (تجريبي)',
    'report' => 'إرسال البلاغ (تجريبي)',
    'complaint' => 'إرسال الشكوى (تجريبي)',
    'technical' => 'إرسال البلاغ التقني (تجريبي)',
  ];

  $title = $titles[$mode];
  $heading = $headings[$mode];
  $subtitle = $subtitles[$mode];
  $submitLabel = $submitLabels[$mode];
  $authUser = auth()->user();
  $prefillName = $authUser?->name ?? '';
  $rawEmail = (string) ($authUser?->email ?? '');
  $prefillEmail = ($rawEmail !== '' && ! str_ends_with(strtolower($rawEmail), '@simulation.example.test'))
    ? $rawEmail
    : '';
  $lockName = $mode === 'complaint' && $authUser !== null;
@endphp

@section('title', $title)

@section('content')
<section class="gov-page-title">
  <div class="gov-container">
    <h2>{{ $title }}</h2>
  </div>
</section>

<section class="section">
  <div class="gov-container">
    <div class="card gov-front-form gov-contact-form-card" id="contact-form" style="scroll-margin-top:140px">
      <header class="gov-front-form-head">
        <h2>{{ $heading }}</h2>
        <p>{{ $subtitle }}</p>
      </header>

      <p class="gov-demo-note">
        واجهة عرض تجريبية؛ لا يتم إرسال الرسائل أو البلاغات
        أو الشكاوى إلى أي جهة.

        @if($mode === 'complaint')
          هذه الواجهة مخصصة للمواطنين؛ تقديم الشكوى فعليًا يتطلب
          تسجيل الدخول والتحقق من الهوية عند تفعيل الخدمة.
        @endif
      </p>

      <form data-demo-form>
        <div class="gov-front-form-grid">
          <div class="form-group">
            <label class="form-label" for="contact-name">
              الاسم الكامل
            </label>

            <input
              class="form-control"
              id="contact-name"
              type="text"
              maxlength="100"
              value="{{ $prefillName }}"
              placeholder="أدخل اسمك الكامل"
              @if($lockName) readonly aria-readonly="true" @endif
              required
            >
            @if($lockName)
              <small class="gov-field-hint">مرتبط بالاسم الموثّق في حسابك الحالي.</small>
            @endif
          </div>

          <div class="form-group">
            <label class="form-label" for="contact-email">
              البريد الإلكتروني
            </label>

            <input
              class="form-control"
              id="contact-email"
              type="email"
              maxlength="254"
              value="{{ $prefillEmail }}"
              placeholder="name@example.com"
              required
            >
          </div>
        </div>

        @if($mode === 'contact')
          <div class="form-group">
            <label class="form-label" for="contact-subject">
              موضوع الرسالة
            </label>

            <input
              class="form-control"
              id="contact-subject"
              type="text"
              maxlength="150"
              placeholder="مثال: استفسار عن خدمة أو متطلبات معاملة"
              required
            >
          </div>
        @endif

        @if($mode === 'report')
          <div class="form-group">
            <label class="form-label" for="contact-authority">
              الجهة المعنية
            </label>

            <select
              class="form-control"
              id="contact-authority"
              required
            >
              <option value="">اختر الجهة</option>
              <option>الأحوال المدنية</option>
              <option>الجوازات</option>
              <option>المرور</option>
            </select>
          </div>
        @endif

        <div class="form-group">
          <label class="form-label" for="contact-message">
            {{ $mode === 'technical' ? 'وصف المشكلة التقنية وخطوات حدوثها (دون كلمات مرور أو رموز تحقق)' : ($mode === 'contact' ? 'نص الرسالة' : 'تفاصيل البلاغ أو الشكوى') }}
          </label>

          <textarea
            class="form-control"
            id="contact-message"
            maxlength="3000"
            placeholder="{{ $mode === 'technical' ? 'اشرح ما حدث وأين ظهر الخطأ...' : 'اكتب التفاصيل بوضوح هنا...' }}"
            required
          ></textarea>
        </div>

        <div class="gov-front-form-actions">
          <button class="btn btn-primary" type="submit">
            {{ $submitLabel }}
          </button>
          <a class="btn btn-outline" href="{{ route('home') }}">العودة إلى الرئيسية</a>
        </div>

        <p
          class="gov-demo-result"
          data-demo-result
          role="status"
          aria-live="polite"
        ></p>

      </form>
    </div>
  </div>
</section>
@endsection
