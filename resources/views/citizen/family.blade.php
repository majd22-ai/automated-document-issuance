@extends('layouts.public')
@section('title', 'التابعين وأفراد الأسرة - حسابي')
@section('content')
<x-workspace-dashboard dashboard-role="citizen">
  <x-workspace-heading title="التابعين وأفراد الأسرة" role-label="مساحة المواطن" description="إضافة وإدارة التابعين ووثائقهم وتواريخ انتهائها وطلبات الأسرة." />
  @include('operations.messages')

  <article class="card ops-card">
    <h2>إضافة تابع تجريبي</h2>
    <form method="POST" action="{{ route('citizen.family.dependents.store') }}" class="ops-form-grid">
      @csrf
      <div class="form-group">
        <label for="dep-name">الاسم الكامل للتابع</label>
        <input id="dep-name" type="text" name="full_name" class="form-control" value="{{ old('full_name') }}" required>
      </div>
      <div class="form-group">
        <label for="dep-relation">صلة القرابة</label>
        <select id="dep-relation" name="relation" class="form-control" required>
          <option value="ابن">ابن</option>
          <option value="ابنة">ابنة</option>
          <option value="زوجة">زوجة</option>
          <option value="والد">والد</option>
          <option value="والدة">والدة</option>
          <option value="تابع آخر">تابع آخر</option>
        </select>
      </div>
      <div class="form-group">
        <label for="dep-id">رقم الهوية / الإقامة التجريبي</label>
        <input id="dep-id" type="text" name="identity_number" class="form-control" value="{{ old('identity_number') }}" required>
      </div>
      <div class="form-group">
        <label for="dep-birth">تاريخ الميلاد</label>
        <input id="dep-birth" type="date" name="birth_date" class="form-control" lang="en" dir="ltr" value="{{ old('birth_date') }}" required>
      </div>
      <div class="form-group">
        <label for="dep-nat">الجنسية</label>
        <input id="dep-nat" type="text" name="nationality" class="form-control" value="{{ old('nationality', 'يمني') }}">
      </div>
      <div class="form-group">
        <label for="dep-doc-type">نوع الوثيقة</label>
        <input id="dep-doc-type" type="text" name="document_type" class="form-control" value="{{ old('document_type', 'هوية تابع / شهادة ميلاد') }}">
      </div>
      <div class="form-group">
        <label for="dep-doc-exp">تاريخ انتهاء الوثيقة</label>
        <input id="dep-doc-exp" type="date" name="document_expiry" class="form-control" lang="en" dir="ltr" value="{{ old('document_expiry') }}">
      </div>
      <div class="form-group" style="display:flex;align-items:flex-end;">
        <button type="submit" class="btn btn-primary">إضافة التابع</button>
      </div>
    </form>
  </article>

  <article class="card ops-card">
    <h2>التابعون المسجلون ووثائقهم</h2>
    <div class="ops-table-wrap">
      <table>
        <thead><tr><th>الاسم</th><th>صلة القرابة</th><th>رقم الهوية/الإقامة</th><th>تاريخ الميلاد</th><th>الوثيقة</th><th>انتهاء الوثيقة</th><th>إجراء</th></tr></thead>
        <tbody>
          @forelse($dependents as $dep)
            <tr>
              <td>{{ $dep->full_name }}</td>
              <td>{{ $dep->relation }}</td>
              <td dir="ltr">{{ $dep->identity_number }}</td>
              <td>{{ $dep->birth_date?->format('Y-m-d') }}</td>
              <td>{{ $dep->document_type }}</td>
              <td>{{ $dep->document_expiry?->format('Y-m-d') ?? 'غير محدد' }}</td>
              <td>
                <form method="POST" action="{{ route('citizen.family.dependents.update', $dep->id) }}" style="display:flex;gap:.35rem;flex-wrap:wrap;align-items:center;margin-bottom:.35rem;">
                  @csrf
                  @method('PATCH')
                  <input type="text" name="relation" class="form-control" value="{{ $dep->relation }}" style="width:95px;" aria-label="صلة القرابة">
                  <input type="text" name="document_type" class="form-control" value="{{ $dep->document_type }}" style="width:130px;" aria-label="نوع الوثيقة">
                  <input type="date" name="document_expiry" class="form-control" value="{{ $dep->document_expiry?->format('Y-m-d') }}" style="width:140px;" aria-label="تاريخ الانتهاء">
                  <button type="submit" class="btn btn-outline">تحديث</button>
                </form>
                <form method="POST" action="{{ route('citizen.family.dependents.destroy', $dep->id) }}"
                      data-confirm-dialog="family_delete_dialog"
                      data-confirm-title="تأكيد حذف التابع"
                      data-confirm-message="هل أنت متأكد من حذف التابع «{{ $dep->full_name }}» من قائمة التابعين؟"
                      data-confirm-text="حذف التابع">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-outline">حذف</button>
                </form>
              </td>
            </tr>
          @empty
            <tr><td colspan="7" class="ops-empty">لا يوجد تابعون مضافون في حسابك بعد. استخدم النموذج أعلاه لإضافة تابع تجريبي.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </article>

  <article class="card ops-card">
    <h2>أفراد الأسرة في السجل المدني التجريبي</h2>
    <div class="ops-table-wrap">
      <table>
        <thead><tr><th>الاسم</th><th>الرقم الوطني</th><th>صلة القرابة</th><th>تاريخ الميلاد</th><th>مكان الميلاد</th></tr></thead>
        <tbody>
          @forelse($members as $member)
            <tr>
              <td>{{ $member->name }}</td>
              <td dir="ltr">{{ $member->national_id }}</td>
              <td>{{ $member->family_role }}</td>
              <td>{{ $member->birth_date }}</td>
              <td>{{ $member->birth_place }}</td>
            </tr>
          @empty
            <tr><td colspan="5" class="ops-empty">لا توجد بيانات أفراد أسرة مرتبطة بسجلك التجريبي حاليًا.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <p class="ops-toolbar" style="margin-top:1rem;">
      <a class="btn btn-primary" href="{{ route('services.catalog.show', 'family-record-issuance') }}">طلب قيد عائلي</a>
      <a class="btn btn-outline" href="{{ route('services.catalog.show', 'birth-certificate-first-issue') }}">إصدار شهادة ميلاد</a>
      <a class="btn btn-outline" href="{{ route('services.catalog.show', 'death-certificate-first-issue') }}">إصدار شهادة وفاة</a>
    </p>
  </article>

  <article class="card ops-card">
    <h2>طلبات التابعين والأسرة</h2>
    <div class="ops-table-wrap">
      <table>
        <thead><tr><th>المرجع</th><th>الخدمة</th><th>الحالة</th></tr></thead>
        <tbody>
          @forelse($familyRequests as $req)
            <tr>
              <td dir="ltr">{{ $req->reference }}</td>
              <td>{{ $req->service_name }}</td>
              <td><span class="ops-status">{{ $req->statusLabel() }}</span></td>
            </tr>
          @empty
            <tr><td colspan="3" class="ops-empty">لم تقدم طلبات تخص أفراد الأسرة بعد.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </article>
</x-workspace-dashboard>
@include('components.confirm-dialog', [
  'id' => 'family_delete_dialog',
  'title' => 'تأكيد حذف التابع',
  'message' => 'هل أنت متأكد من حذف هذا التابع من حسابك؟',
  'confirmText' => 'حذف التابع',
  'cancelText' => 'إلغاء',
  'confirmVariant' => 'danger',
])
@pushOnce('scripts')
  <script src="{{ asset('js/confirm-form.js') }}?v={{ filemtime(public_path('js/confirm-form.js')) }}" defer></script>
@endPushOnce
@endsection
