@extends('layouts.public')
@section('title', 'تفاصيل الطلب - لوحة الإدارة')
@section('content')
<section class="ops-section">
  <div class="container">
    <div class="ops-page-head">
      <h1>تفاصيل الطلب: <span dir="ltr">{{ $application->reference }}</span></h1>
      <p>{{ $application->service_name }} — الحالة الحالية: <strong>{{ $application->statusLabel() }}</strong></p>
    </div>

    @include('operations.messages')

    <x-request-progress :application="$application" :is-staff="true" />
    @if(isset($nextAction))
      <p class="ops-help" style="margin-bottom:1rem;"><strong>الخطوة التالية في المسار:</strong> {{ $nextAction }}</p>
    @endif

    <article class="card ops-card">
      <h2>بيانات الطلب ومقدمه</h2>
      <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.75rem;">
        <div><dt>الرقم المرجعي</dt><dd dir="ltr">{{ $application->reference }}</dd></div>
        <div><dt>مقدم الطلب</dt><dd>{{ $application->citizen?->name }}</dd></div>
        <div><dt>الرقم الوطني</dt><dd dir="ltr">{{ $application->citizen?->nationalIdentity() ?? '-' }}</dd></div>
        <div><dt>الخدمة</dt><dd>{{ $application->service_name }}</dd></div>
        <div><dt>تاريخ التقديم</dt><dd>{{ $application->submitted_at?->format('Y-m-d H:i') ?? $application->created_at?->format('Y-m-d H:i') }}</dd></div>
        <div><dt>آخر تحديث</dt><dd>{{ $application->updated_at?->format('Y-m-d H:i') }}</dd></div>
      </dl>

      @if(is_array($application->request_data) && $application->request_data !== [])
        @php
          $fieldLabels = collect($application->service_snapshot['application_fields'] ?? $application->service?->application_fields ?? [])->pluck('label', 'key')->all();
        @endphp
        <h3 style="margin-top:1.25rem;">البيانات المدخلة في النموذج</h3>
        <dl style="display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:.75rem;">
          @foreach($application->request_data as $key => $val)
            <div><dt>{{ $fieldLabels[$key] ?? $key }}</dt><dd>{{ is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : $val }}</dd></div>
          @endforeach
        </dl>
      @endif
    </article>

    <article class="card ops-card">
      <h2>المرفقات</h2>
      <div class="ops-table-wrap">
        <table>
          <thead><tr><th>المستند</th><th>اسم الملف</th><th>حالة المراجعة</th><th>إجراء</th></tr></thead>
          <tbody>
            @forelse($application->attachments as $att)
              <tr>
                <td>{{ $att->document_name }}</td>
                <td>{{ $att->display_name }}</td>
                <td>{{ $att->review_status }}</td>
                <td>
                  <a class="btn btn-outline" href="{{ route('attachments.download', $att) }}">تنزيل</a>
                </td>
              </tr>
            @empty
              <tr><td colspan="4" class="ops-empty">لا توجد مرفقات لهذا الطلب.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </article>

    <article class="card ops-card">
      <h2>تحديث حالة الطلب وإرسال إشعار</h2>
      @php
        $previousAction = old('action');
        $previousReason = old('reason');
      @endphp
      <form method="POST" action="{{ route('admin.requests.status', ['id' => $application->id] + $returnContext) }}">
        @csrf
        <div class="ops-form-grid">
          <div class="form-group">
            <label for="adm-action">الإجراء الإداري</label>
            <select id="adm-action" name="action" class="form-control" required>
              <option value="start_review" @selected($previousAction === 'start_review')>تحويل إلى قيد المراجعة</option>
              <option value="accept" @selected($previousAction === 'accept')>قبول أولي</option>
              <option value="approve" @selected($previousAction === 'approve')>اعتماد / موافقة نهائية</option>
              <option value="requires_correction" @selected($previousAction === 'requires_correction')>طلب استكمال مستندات / تصحيح</option>
              <option value="reject" @selected($previousAction === 'reject')>رفض الطلب</option>
              <option value="complete" @selected($previousAction === 'complete')>إكمال الطلب</option>
            </select>
          </div>
          <div class="form-group">
            <label for="adm-reason">السبب / الملاحظة الإدارية (مطلوب عند الاستكمال أو الرفض)</label>
            <input id="adm-reason" type="text" name="reason" class="form-control" value="{{ is_string($previousReason) ? $previousReason : '' }}" @error('reason') aria-invalid="true" aria-describedby="adm-reason-error" @enderror>
            @error('reason')
              <p id="adm-reason-error" class="text-danger">{{ $message }}</p>
            @enderror
          </div>
        </div>
        <button type="submit" class="btn btn-primary" style="margin-top:1rem;">حفظ وتحديث الحالة</button>
        <a href="{{ route('admin.requests.index', $returnFilters) }}" class="btn btn-outline" style="margin-top:1rem;">العودة لقائمة الطلبات</a>
      </form>
    </article>

    <article class="card ops-card">
      <h2>الخط الزمني لتقدم الطلب</h2>
      @if(isset($timeline))
        <ol style="margin-bottom:1.5rem;">
          @forelse($timeline as $entry)
            <li style="margin-block:.75rem;">
              <strong>{{ \App\Services\Tracking\ApplicationTimeline::LABELS[$entry->action] ?? 'تحديث الطلب' }}</strong>
              — <time dir="ltr">{{ $entry->occurred_at }}</time>
              @if($entry->public_reason)<p style="margin:.25rem 0 0;">{{ $entry->public_reason }}</p>@endif
              @if($entry->action === 'delivery_status')<p style="margin:.25rem 0 0;">{{ \App\Models\DocumentDelivery::LABELS[$entry->to_status] ?? 'تحديث مسجل للتسليم' }}</p>@endif
            </li>
          @empty
            <li>لا توجد مراحل مؤرخة مسجلة حتى الآن.</li>
          @endforelse
        </ol>
        {{ $timeline->links() }}
      @endif

      <h3>سجل قرارات المراجعة</h3>
      <div class="ops-table-wrap">
        <table>
          <thead><tr><th>التاريخ والوقت</th><th>الإجراء</th><th>من</th><th>إلى</th><th>المسؤول</th><th>الملاحظة</th></tr></thead>
          <tbody>
            @forelse($application->reviewDecisions as $dec)
              <tr>
                <td>{{ $dec->decided_at?->format('Y-m-d H:i') }}</td>
                <td>{{ $dec->action }}</td>
                <td>{{ $dec->from_status ?? '-' }}</td>
                <td>{{ $dec->to_status }}</td>
                <td>{{ $dec->actor?->name ?? '-' }}</td>
                <td>{{ $dec->public_reason ?? '-' }}</td>
              </tr>
            @empty
              <tr><td colspan="6" class="ops-empty">لا توجد قرارات مسجلة حتى الآن.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </article>
  </div>
</section>
@endsection
