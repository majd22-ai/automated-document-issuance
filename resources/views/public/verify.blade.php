@extends('layouts.public')

@section('title', 'التحقق الإلكتروني الموحد من الوثائق')

@section('content')
<section class="section">
  <div class="container" style="max-width:780px;">
    <div class="ops-page-head">
      <h1>بوابة التحقق الإلكتروني الموحد من الوثائق</h1>
      <p class="ops-help">أدخل رقم الوثيقة الرسمي أو رمز التحقق الإلكتروني للتحقق الفوري من صحة وسريان الوثائق الصادرة عبر المنصة.</p>
    </div>

    <article class="card ops-card" style="padding:1.5rem;">
      <form method="POST" action="{{ route('public.verify.submit') }}">
        @csrf
        <div class="form-group">
          <label for="verify-code">رقم الوثيقة أو رمز التحقق الإلكتروني</label>
          <div style="display:flex;flex-wrap:wrap;gap:0.75rem;margin-top:0.5rem;">
            <input
              id="verify-code"
              type="text"
              name="code"
              value="{{ old('code', $query) }}"
              class="form-control"
              style="flex:1 1 280px;"
              placeholder="مثال: DL-2026-000001 أو رمز التحقق المكون من 64 حرفًا"
              required
            >
            <button type="submit" class="btn btn-primary">تحقق الآن</button>
          </div>
          @error('code')
            <div class="alert alert-danger" role="alert" style="margin-top:0.75rem;">{{ $message }}</div>
          @enderror
        </div>
      </form>

      @if($result !== null)
        <div style="margin-top:1.5rem;padding-top:1.25rem;border-top:1px solid var(--border-light);">
          @if($result['found'])
            <div class="alert {{ $result['is_valid'] ? 'alert-success' : 'alert-danger' }}" role="status" style="margin-bottom:1rem;">
              {{ $result['is_valid'] ? 'الوثيقة موثقة وسارية المفعول في السجل الوطني.' : 'تم العثور على الوثيقة ولكن حالتها غير سارية حاليًا (' . $result['status_label'] . ').' }}
            </div>
            <dl>
              <dt>نوع الوثيقة</dt><dd>{{ $result['document_type'] }}</dd>
              <dt>رقم الوثيقة</dt><dd dir="ltr">{{ $result['document_number'] }}</dd>
              <dt>اسم صاحب الوثيقة</dt><dd>{{ $result['holder_name'] }}</dd>
              <dt>حالة الوثيقة</dt><dd>{{ $result['status_label'] }}</dd>
              <dt>تاريخ الإصدار</dt><dd>{{ $result['issued_at'] }}</dd>
              <dt>تاريخ الانتهاء</dt><dd>{{ $result['expires_at'] }}</dd>
            </dl>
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
@endsection
