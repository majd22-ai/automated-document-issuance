@extends('layouts.public')

@section('title', 'التحقق الإلكتروني الموحد من الوثائق')

@section('content')
  <div class="nat-page">
    <section class="nat-hero" style="padding:2.5rem 0 3rem;" aria-labelledby="verify-hero-title">
      <div class="nat-container">
        <a href="{{ route('home') }}" class="gw-back-link">
          <span>← العودة لاختيار البوابة (أفراد / أعمال / حكومات)</span>
        </a>
        <h1 id="verify-hero-title" class="nat-hero-title" style="margin-bottom:0.6rem;">
          بوابة التحقق الإلكتروني <span>الموحد من الوثائق</span>
        </h1>
        <p class="nat-hero-desc" style="margin-bottom:0;">
          أدخل رقم الوثيقة الرسمي أو رمز التحقق الإلكتروني للتحقق الفوري من صحة وسريان الوثائق الصادرة عبر المنصة الوطنية.
        </p>
      </div>
    </section>

    <section class="nat-section" style="padding:2.75rem 0;">
      <div class="nat-container" style="max-width:780px;">
        <article class="ab-profile-card">
          <form method="POST" action="{{ route('public.verify.submit') }}">
            @csrf
            <label for="verify-code" style="display:block;font-weight:800;margin-bottom:0.5rem;">
              رقم الوثيقة أو رمز التحقق الإلكتروني
            </label>
            <div style="display:flex;flex-wrap:wrap;gap:0.75rem;">
              <input
                id="verify-code"
                type="text"
                name="code"
                value="{{ old('code', $query) }}"
                class="form-control"
                style="flex:1 1 280px;min-height:46px;"
                placeholder="مثال: DL-2026-000001 أو رمز التحقق المكون من 64 حرفًا"
                required
              >
              <button type="submit" class="nat-btn-primary" style="border:0;cursor:pointer;">
                <x-icon name="search" />
                <span>تحقق الآن</span>
              </button>
            </div>
            @error('code')
              <div class="alert alert-danger" role="alert" style="margin-top:0.75rem;">{{ $message }}</div>
            @enderror
          </form>

          @if($result !== null)
            <div style="margin-top:1.5rem;padding-top:1.25rem;border-top:1px solid var(--ab-border);">
              @if($result['found'])
                <div class="alert {{ $result['is_valid'] ? 'alert-success' : 'alert-danger' }}" role="status" style="margin-bottom:1rem;">
                  {{ $result['is_valid'] ? 'الوثيقة موثقة وسارية المفعول في السجل الوطني.' : 'تم العثور على الوثيقة ولكن حالتها غير سارية حاليًا (' . $result['status_label'] . ').' }}
                </div>
                <div class="ab-profile-grid">
                  <div class="ab-profile-field"><span>نوع الوثيقة</span><strong>{{ $result['document_type'] }}</strong></div>
                  <div class="ab-profile-field"><span>رقم الوثيقة</span><strong dir="ltr">{{ $result['document_number'] }}</strong></div>
                  <div class="ab-profile-field"><span>اسم صاحب الوثيقة</span><strong>{{ $result['holder_name'] }}</strong></div>
                  <div class="ab-profile-field"><span>حالة الوثيقة</span><strong>{{ $result['status_label'] }}</strong></div>
                  <div class="ab-profile-field"><span>تاريخ الإصدار</span><strong>{{ $result['issued_at'] }}</strong></div>
                  <div class="ab-profile-field"><span>تاريخ الانتهاء</span><strong>{{ $result['expires_at'] }}</strong></div>
                </div>
              @else
                <div class="alert alert-danger" role="alert">
                  لم يتم العثور على أي وثيقة مطابقة للرقم أو الرمز المدخل. تأكد من صحة البيانات وحاول مجددًا.
                </div>
              @endif
            </div>
          @endif
        </article>
      </div>
    </section>
  </div>
@endsection
